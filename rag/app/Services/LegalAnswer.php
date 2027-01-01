<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeQa;
use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Models\McpServer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LegalAnswer
{
    public function __construct(private LawSearch $search, private VectorSearch $vectors, private ModelGateway $gateway) {}

    /** Greeting/about questions must not trigger source retrieval or tools. */
    public function intent(string $q): ?string
    {
        $text = trim(preg_replace('/[^\p{L}\p{N} ]+/u', ' ', PersianText::normalize($q)));
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (in_array($text, ['سلام', 'سلام علیکم', 'درود', 'وقت بخیر', 'صبح بخیر', 'عصر بخیر', 'شب بخیر', 'خسته نباشید', 'سلام چطوری', 'سلام خوبی', 'چطوری', 'خوبی'], true)) {
            return 'greeting';
        }
        foreach ([__('ui.legal_answer.s1'), __('ui.legal_answer.s2'), __('ui.legal_answer.s3'), __('ui.legal_answer.s4'), __('ui.legal_answer.s5'), __('ui.legal_answer.s6'), __('ui.legal_answer.s7'), __('ui.legal_answer.s8'), __('ui.legal_answer.s9'), __('ui.legal_answer.s10'), __('ui.legal_answer.s11'), __('ui.legal_answer.s12'), __('ui.legal_answer.s13'), __('ui.legal_answer.s14')] as $phrase) {
            if (str_contains($text, $phrase)) {
                return 'about';
            }
        }

        return null;
    }

    public function answer(string $q, bool $external, LegalSetting $settings, ?callable $emit = null, string $user = 'visitor'): array
    {
        $started = hrtime(true);
        $firstTokenMs = null;
        $innerEmit = $emit ?? static function (string $delta) {};
        $emit = function (string $delta) use ($innerEmit, $started, &$firstTokenMs) {
            if ($firstTokenMs === null && trim($delta) !== '') {
                $firstTokenMs = (int) round((hrtime(true) - $started) / 1_000_000);
            }
            $innerEmit($delta);
        };
        $timings = [];
        $result = $this->answerInternal($q, $external, $settings, $emit, $user, $timings);
        $timings['llm_first_token_ms'] = $firstTokenMs;
        $timings['total_ms'] = (int) round((hrtime(true) - $started) / 1_000_000);
        $result['timings'] = $timings;
        try {
            // Stage timings only: never the question, answer or secrets.
            app(UsageRecorder::class)->record($settings, 'rag_timing', $settings->provider, $settings->model,
                0, 0, 0, 0, ['timings' => $timings, 'refs' => count($result['refs'] ?? [])]);
        } catch (Throwable) {
        }

        return $result;
    }

    private function answerInternal(string $q, bool $external, LegalSetting $settings, callable $emit, string $user, array &$timings): array
    {
        $intent = $this->intent($q);
        if ($intent === 'greeting') {
            $body = __('ui.legal_answer.s15').$settings->name.__('ui.legal_answer.s16');
            foreach (preg_split('/(?<=\s)/u', $body) as $word) {
                $emit($word);
            }

            return ['body' => $body, 'refs' => []];
        }
        if ($this->isNextStep($q)) {
            $continued = $this->continueTutorial($settings, $user, $emit);
            if ($continued) {
                return $continued;
            }
        }
        if ($intent === 'about') {
            return ['body' => __('ui.legal_answer.s17').$settings->name.__('ui.legal_answer.s18'), 'refs' => []];
        }
        // فروش‌یار: catalog price/stock/order answers come only from the
        // catalog, before any model call. Bots without the toggle keep
        // the exact previous behaviour.
        $catalog = app(CatalogSales::class);
        if ($catalog->enabled($settings)) {
            $catalogAnswer = $catalog->answer($settings, $q);
            if ($catalogAnswer) {
                foreach (preg_split('/(?<=\s)/u', $catalogAnswer['body']) as $word) {
                    $emit($word);
                }

                return $catalogAnswer;
            }
            if ($catalog->capExceeded($settings)) {
                $external = false;
            }
        }
        if ($external && $settings->organization?->capExceeded()) {
            $external = false;
        }
        // A panel service of type Open Web UI answers from its own
        // knowledge (e.g. dadban2), exactly like the direct provider:
        // the question must not be gated by dadban's local sources.
        $directKnowledge = in_array($settings->provider, ['openwebui', 'dify'], true)
            || $settings->chatService?->type === 'openwebui';
        if ($external && $directKnowledge) {
            try {
                $result = $this->gateway->chatWithSources($settings, $q, [], $user, $emit);
                if (trim($result['body']) !== '') {
                    // Preserve Open WebUI citations as dadban refs so the
                    // widget/playground source list shows the PDF chunks.
                    return ['body' => $result['body'], 'refs' => $result['refs']];
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }

            return ['body' => __('ui.legal_answer.s19'), 'refs' => []];
        }
        // Repeated-question cache (opt-in): keyed by org+bot+
        // provider+model+question hash+normalization+knowledge
        // version, so an edited source never returns a stale answer.
        $cache = app(KnowledgeCache::class);
        if ($external && $cache->enabled($settings)) {
            $cached = $cache->answer($settings, $q);
            if ($cached) {
                foreach (preg_split('/(?<=\s)/u', $cached['body']) as $word) {
                    $emit($word);
                }
                $timings['cache_hit'] = 1;

                return ['body' => $cached['body'], 'refs' => $cached['refs'], 'cache_hit' => true];
            }
        }
        $localStarted = hrtime(true);
        $refs = $this->search->local($q, $settings->id);
        $timings['local_search_ms'] = (int) round((hrtime(true) - $localStarted) / 1_000_000);
        $warning = '';
        if ($external && $settings->embedding_model) {
            try {
                $detailed = $this->vectors->findDetailed($settings, $q, 20);
                $semantic = $detailed['refs'];
                $timings += $detailed['timings'];
                if (! empty($detailed['metadata_filter']['fallback'])) {
                    // Explicit, never silent: recorded in timings/meta
                    // and returned for the panel report.
                    $timings['metadata_filter_fallback'] = 1;
                }
                $refs = collect([$refs[0] ?? null, ...$semantic, ...array_slice($refs, 1)])->filter()
                    ->unique(fn ($ref) => ($ref['source_id'] ?? '').'|'.($ref['child_text'] ?? $ref['text'] ?? ''))
                    ->values()->all();
                // A relevant visual guide must not be crowded out by text
                // chunks: keep the best media ref in the final set.
                $mediaRef = collect($semantic)->first(fn ($ref) => ! empty($ref['media']));
                if ($mediaRef && ! collect($refs)->contains(fn ($ref) => ! empty($ref['media']))) {
                    $refs = array_slice([...$refs, $mediaRef], -4);
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('embedding', $e, $settings->id);
                // Internal diagnostic only: end users must not see provider
                // failures; the error log already recorded it above.
            }
        }
        if ($external && $settings->dadras) {
            try {
                $refs = array_slice(array_merge($refs, $this->search->dadras($q)), 0, 6);
                try {
                    app(UsageRecorder::class)->record($settings, 'mcp', 'dadras', 'search_iranian_law');
                } catch (Throwable) {
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('mcp', $e, $settings->id);
                // Dadras is an optional external source; its failure is
                // logged, not shown to the visitor.
            }
        }
        $refs = array_values(array_filter($refs, fn (array $ref) => $this->search->matchesIdentifiers($q, ($ref['title'] ?? '').' '.($ref['text'] ?? ''))));
        $ranked = $this->search->rerank($refs, $q);
        $refs = array_slice($ranked, 0, 4);
        $mediaRef = collect($ranked)->first(fn ($ref) => ! empty($ref['media']));
        if ($mediaRef && ! collect($refs)->contains(fn ($ref) => ! empty($ref['media']))) {
            $refs[3] = $mediaRef;
        }
        if (! $refs) {
            app(KnowledgeLoop::class)->recordUnanswered($settings, $q);

            return ['body' => $warning.__('ui.legal_answer.s23'), 'refs' => []];
        }
        $refs = $this->filterContentAccess($refs, $settings);
        if (! $refs) {
            return ['body' => $warning.__('ui.legal_answer.s23'), 'refs' => []];
        }
        if (! empty($refs[0]['qa_id'])) {
            $qaAnswer = $this->qaAnswer($q, $settings, $refs[0], $emit);
            if ($qaAnswer) {
                return $qaAnswer;
            }
        }
        // Article/tutorial refs are suggestions below the answer;
        // the answer itself is written directly for the question,
        // never the article summary plus a quoted chunk.
        if (! empty($refs[0]['tutorial_id'])) {
            $tutorial = KnowledgeTutorial::where('bot_id', $settings->id)->where('active', true)->find($refs[0]['tutorial_id']);
            if ($tutorial) {
                return $this->tutorialAnswer($settings, $tutorial, max(1, (int) ($refs[0]['step_position'] ?? 1)), $emit, $user);
            }
        }
        $p = $settings->chatService?->config() ?? config('legal.providers.'.$settings->provider);
        if ($external && $settings->model && $p && $p['url'] && ($p['key'] || in_array($settings->provider, ['custom', 'ollama'], true))) {
            try {
                $llmStarted = hrtime(true);
                $answer = $this->gateway->chat($settings, $q, $refs, $user, $emit);
                $timings['llm_total_ms'] = (int) round((hrtime(true) - $llmStarted) / 1_000_000);
                if (is_string($answer) && trim($answer) !== '') {
                    // Sources are shown separately under the answer, so a
                    // model reply without [n] markers is still usable;
                    // discarding it used to dump the raw chunk instead.
                    // Only out-of-range markers are removed.
                    $refs = $this->enrichContentRefs($refs);
                    $body = $this->withInlineImage($this->cleanHumanAnswer($answer), $refs);

                    $final = ['body' => $this->appendCatalog($warning.$body, $q, $settings), 'refs' => $refs];
                    if ($cache->enabled($settings)) {
                        $cache->storeAnswer($settings, $q, $final['body'], $refs);
                    }

                    return $final;
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }
            // Model unavailable: fall through to the clean excerpt below.
        }

        $refs = $this->enrichContentRefs($refs);
        $body = $warning.$this->withInlineImage($this->directAnswer($q, $refs[0]), $refs);
        foreach (preg_split('/(?<=\s)/u', $body) as $word) {
            $emit($word);
        }

        $final = ['body' => $this->appendCatalog($body, $q, $settings), 'refs' => $refs];
        if ($external && $cache->enabled($settings)) {
            $cache->storeAnswer($settings, $q, $final['body'], $refs);
        }

        return $final;
    }

    private function filterContentAccess(array $refs, LegalSetting $settings): array
    {
        if (! Schema::hasTable('knowledge_tutorials')) {
            return $refs;
        }

        return array_values(array_filter($refs, function ($ref) use ($settings) {
            if (! empty($ref['qa_id'])) {
                $qa = KnowledgeQa::where('bot_id', $settings->id)->where('active', true)->find($ref['qa_id']);

                return $qa && $settings->canAccessContent('qa', $qa->category);
            }
            if (! empty($ref['article_id'])) {
                $article = KnowledgeArticle::where('bot_id', $settings->id)->where('status', 'published')->find($ref['article_id']);

                return $article && $settings->canAccessContent('article', $article->category);
            }
            if (! empty($ref['tutorial_id'])) {
                $tutorial = KnowledgeTutorial::where('bot_id', $settings->id)->where('active', true)
                    ->where(fn ($q) => $q->where('status', 'published')->orWhereNull('status'))->find($ref['tutorial_id']);

                return $tutorial && $settings->canAccessContent('tutorial', $tutorial->category);
            }

            return $settings->canAccessContent('knowledge');
        }));
    }

    private function qaAnswer(string $q, LegalSetting $settings, array $ref, callable $emit): ?array
    {
        $qa = KnowledgeQa::where('bot_id', $settings->id)->where('active', true)->find($ref['qa_id']);
        if (! $qa || $qa->isExpired() || ! $settings->canAccessContent('qa', $qa->category)) {
            return null;
        }
        $normalize = fn ($text) => trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N} ]+/u', ' ', PersianText::normalize($text))));
        $query = $normalize($q);
        $candidates = array_filter(array_merge([$qa->question], preg_split('/\R+|[,،;؛]+/u', (string) $qa->variants) ?: []));
        $close = false;
        foreach ($candidates as $candidate) {
            $candidate = $normalize($candidate);
            if ($candidate === '' || $query === '') {
                continue;
            }
            if ($candidate === $query || str_contains($query, $candidate) || str_contains($candidate, $query)) {
                $close = true;
                break;
            }
            $a = array_unique(explode(' ', $query));
            $b = array_unique(explode(' ', $candidate));
            if ($a && count(array_intersect($a, $b)) / max(count($a), count($b)) >= 0.6) {
                $close = true;
                break;
            }
        }
        if (! $close) {
            return null;
        }
        $body = $qa->answer;
        app(KnowledgeLoop::class)->recordQaHit($settings, $qa, (float) ($ref['score'] ?? $ref['semantic_score'] ?? 0), $q);
        foreach (preg_split('/(?<=\s)/u', $body) as $word) {
            $emit($word);
        }
        $refs = [[
            'source_id' => $ref['source_id'] ?? null,
            'title' => $qa->question,
            'url' => $qa->related_url ?: '',
            'text' => $qa->answer,
            'source' => __('media.qa_label'),
            'qa_id' => $qa->id,
        ]];
        if ($qa->relatedArticle && $qa->relatedArticle->status === 'published' && $settings->canAccessContent('article', $qa->relatedArticle->category)) {
            $refs[] = $this->articleRef($qa->relatedArticle);
        }
        if ($qa->relatedTutorial && $qa->relatedTutorial->active && $settings->canAccessContent('tutorial', $qa->relatedTutorial->category)) {
            $refs[] = $this->tutorialRef($qa->relatedTutorial);
        }
        if ($qa->related_url) {
            $refs[0] += ['link_type' => 'article', 'link_url' => $qa->related_url, 'link_label' => __('media.read_more')];
        }

        return ['body' => $body, 'refs' => $refs];
    }

    private function articleRef(KnowledgeArticle $article): array
    {
        return [
            'title' => $article->title, 'url' => $article->publicUrl(),
            'text' => $article->summary ?: mb_strimwidth(strip_tags($article->body), 0, 500, '…'),
            'source' => __('media.article_label'), 'article_id' => $article->id,
            'link_type' => 'article', 'link_url' => $article->publicUrl(), 'link_label' => __('media.read_article'),
            'media' => $this->articleMedia($article),
        ];
    }

    private function tutorialRef(KnowledgeTutorial $tutorial): array
    {
        return [
            'title' => $tutorial->title, 'url' => $tutorial->slug ? $tutorial->publicUrl() : '',
            'text' => $tutorial->description ?: '', 'source' => __('media.tutorial_label'),
            'tutorial_id' => $tutorial->id,
            'link_type' => 'tutorial', 'link_url' => $tutorial->slug ? $tutorial->publicUrl() : '',
            'link_label' => __('media.view_tutorial'),
            'media' => $this->tutorialMedia($tutorial),
        ];
    }

    /** Cover image of an article, shown inside the chat answer so the
     *  visitor does not have to leave the chat to see it. */
    private function articleMedia(KnowledgeArticle $article): ?array
    {
        $cover = $article->cover;
        if (! $cover?->media_path) {
            return null;
        }

        return [
            'type' => 'image',
            'image_url' => MediaIndexer::mediaUrl($cover->id, basename($cover->media_path)),
            'title' => $article->title,
            'parts' => [],
        ];
    }

    /** Main video (uploaded or external) of a tutorial, playable
     *  inside the chat answer. */
    private function tutorialMedia(KnowledgeTutorial $tutorial): ?array
    {
        $main = method_exists($tutorial, 'mainVideo') ? $tutorial->mainVideo : null;
        if ($main?->media_path) {
            return [
                'type' => 'video',
                'video_url' => MediaIndexer::mediaUrl($main->id, basename($main->media_path)),
                'frame_url' => null,
                'start' => 0.0,
                'end' => null,
                'title' => $tutorial->title,
                'parts' => [],
            ];
        }
        $external = method_exists($tutorial, 'externalVideoUrlAt') ? $tutorial->externalVideoUrlAt() : null;
        if ($external) {
            return [
                'type' => 'external_video',
                'video_url' => $external,
                'start' => (float) ($tutorial->external_video_start_seconds ?? 0),
                'title' => $tutorial->title,
                'parts' => [],
            ];
        }

        return null;
    }

    private function enrichContentRefs(array $refs): array
    {
        if (! Schema::hasTable('knowledge_articles')) {
            return $refs;
        }
        foreach ($refs as &$ref) {
            if (! empty($ref['article_id'])) {
                $article = KnowledgeArticle::find($ref['article_id']);
                if ($article) {
                    $ref += ['link_type' => 'article', 'link_url' => $article->publicUrl(), 'link_label' => __('media.read_article')];
                    $ref['url'] = $article->publicUrl();
                    $ref['suggestion'] = true;
                    $ref['text'] = mb_strimwidth(trim((string) ($article->summary ?: '')), 0, 220, '…');
                    if (empty($ref['media'])) {
                        $ref['media'] = $this->articleMedia($article);
                    }
                }
            } elseif (! empty($ref['tutorial_id'])) {
                $tutorial = KnowledgeTutorial::find($ref['tutorial_id']);
                if ($tutorial?->slug) {
                    $ref += ['link_type' => 'tutorial', 'link_url' => $tutorial->publicUrl(), 'link_label' => __('media.view_tutorial')];
                    $ref['url'] = $tutorial->publicUrl();
                    $ref['suggestion'] = true;
                    $ref['text'] = mb_strimwidth(trim((string) ($tutorial->description ?: '')), 0, 220, '…');
                }
                if ($tutorial && empty($ref['media']) && empty($ref['step_position'])) {
                    $ref['media'] = $this->tutorialMedia($tutorial);
                }
            }
        }

        return $refs;
    }

    private function isNextStep(string $q): bool
    {
        $text = trim(preg_replace('/\s+/u', ' ', PersianText::normalize($q)));

        return in_array($text, ['مرحله بعد', 'مرحله بعدی', 'ادامه بده', 'ادامه', 'بعدی', 'بعدش چی', 'مرحله بعد رو بگو'], true);
    }

    private function continueTutorial(LegalSetting $settings, string $user, callable $emit): ?array
    {
        if (! Schema::hasTable('consultations') || ! Schema::hasColumn('consultations', 'tutorial_id')) {
            return null;
        }
        $chat = Consultation::whereKey($user)->where('bot_id', $settings->id)->first();
        if (! $chat?->tutorial_id) {
            return null;
        }
        $tutorial = KnowledgeTutorial::where('bot_id', $settings->id)->where('active', true)->find($chat->tutorial_id);
        if ($tutorial && ! $settings->canAccessContent('tutorial', $tutorial->category)) {
            return null;
        }
        if (! $tutorial) {
            return null;
        }
        $next = (int) ($chat->tutorial_step_position ?? 0) + 1;
        if ($next > $tutorial->steps()->count()) {
            $body = __('media.tutorial_finished', ['title' => $tutorial->title]);
            foreach (preg_split('/(?<=\s)/u', $body) as $word) {
                $emit($word);
            }
            $chat->update(['tutorial_id' => null, 'tutorial_step_position' => null]);

            return ['body' => $body, 'refs' => []];
        }

        return $this->tutorialAnswer($settings, $tutorial, $next, $emit, $user);
    }

    private function tutorialAnswer(LegalSetting $settings, KnowledgeTutorial $tutorial, int $position, callable $emit, string $user): array
    {
        $steps = $tutorial->steps()->get();
        $step = $steps->firstWhere('position', $position) ?? $steps->first();
        if (! $step) {
            return ['body' => __('ui.legal_answer.s23'), 'refs' => []];
        }
        $position = $step->position;
        $lines = [
            '### '.$tutorial->title,
            '**'.__('media.tutorial_step_of', ['number' => strtr((string) $position, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']), 'total' => strtr((string) $steps->count(), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'])]).' — '.$step->title.'**',
        ];
        if ($step->safety) {
            $lines[] = '⚠️ '.$step->safety;
        }
        $lines[] = $step->body;
        $lines[] = $position < $steps->count()
            ? __('media.tutorial_say_next')
            : __('media.tutorial_last_step');
        $body = implode("\n\n", $lines);
        foreach (preg_split('/(?<=\s)/u', $body) as $word) {
            $emit($word);
        }
        if (Schema::hasTable('consultations') && Schema::hasColumn('consultations', 'tutorial_id')) {
            Consultation::whereKey($user)->where('bot_id', $settings->id)
                ->update(['tutorial_id' => $tutorial->id, 'tutorial_step_position' => $position]);
        }

        $refs = [];
        $sources = $step->sources()->where('active', true)->orderBy('id')->get();
        foreach ($sources as $source) {
            $chunk = DB::table('knowledge_chunks')->where('source_id', $source->id)->orderBy('id')->first();
            $media = $chunk?->media_meta ? json_decode($chunk->media_meta, true) : null;
            $refs[] = [
                'source_id' => $source->id,
                'title' => $tutorial->title.' — '.__('media.tutorial_step_label', ['number' => $position]).' — '.$step->title,
                'url' => $source->url,
                'text' => $chunk?->excerpt ?: $source->body,
                'source' => __('media.tutorial_label'),
                'tutorial_id' => $tutorial->id,
                'tutorial_step_id' => $step->id,
                'step_position' => $position,
                'media' => is_array($media) ? $media : null,
            ];
        }
        if ($tutorial->main_video_source_id && ($step->video_start !== null || $step->video_end !== null)) {
            $main = $tutorial->mainVideo;
            if ($main?->media_path) {
                $refs[] = [
                    'source_id' => $main->id,
                    'title' => $tutorial->title.' — '.__('media.tutorial_step_label', ['number' => $position]).' — '.$step->title,
                    'url' => '',
                    'text' => $step->body,
                    'source' => __('media.tutorial_label'),
                    'tutorial_id' => $tutorial->id,
                    'tutorial_step_id' => $step->id,
                    'step_position' => $position,
                    'media' => [
                        'type' => 'video',
                        'video_url' => MediaIndexer::mediaUrl($main->id, basename($main->media_path)),
                        'frame_url' => null,
                        'start' => (float) ($step->video_start ?? 0),
                        'end' => $step->video_end !== null ? (float) $step->video_end : null,
                        'parts' => [],
                        'title' => $tutorial->title.' — '.$step->title,
                        'tutorial_id' => $tutorial->id,
                        'tutorial_step_id' => $step->id,
                        'step_position' => $position,
                    ],
                ];
            }
        }

        // The tutorial main video must be playable inside the chat even
        // when this step has no time range in it.
        if (! collect($refs)->contains(fn ($ref) => ($ref['media']['type'] ?? null) === 'video')) {
            $mainMedia = $this->tutorialMedia($tutorial);
            if (($mainMedia['type'] ?? null) === 'video') {
                $refs[] = [
                    'title' => $tutorial->title,
                    'url' => $tutorial->slug ? $tutorial->publicUrl() : '',
                    'text' => $step->body,
                    'source' => __('media.tutorial_label'),
                    'tutorial_id' => $tutorial->id,
                    'link_type' => 'tutorial',
                    'link_url' => $tutorial->slug ? $tutorial->publicUrl() : '',
                    'link_label' => __('media.view_tutorial'),
                    'media' => $mainMedia,
                ];
            }
        }

        return ['body' => $body, 'refs' => $this->enrichContentRefs(array_values(array_filter($refs)))];
    }

    /** Buying questions on a bot with the Digikala MCP server get live
     *  read-only prices appended; without a key the answer continues
     *  with a clear no-price note and never invents a number. */
    private function appendCatalog(string $body, string $q, LegalSetting $settings): string
    {
        if (! preg_match('/خرید|بخرم|قیمت|بودجه|پیشنهاد.*چرخ|چرخ.*پیشنهاد/u', $q)) {
            return $body;
        }
        $hasDigikala = McpServer::where('enabled', true)
            ->where(fn ($query) => $query->where('bot_id', $settings->id)->orWhereNull('bot_id'))
            ->where('name', 'like', '%دیجی‌کالا%')->exists();
        if (! $hasDigikala) {
            return $body;
        }
        $result = app(DigikalaCatalog::class)->search($settings, 'چرخ خیاطی '.$q, DigikalaCatalog::budgetFromQuestion($q));
        if (! $result['ok']) {
            return $body."\n\n".$result['message'];
        }
        $lines = [str_replace(':time', $result['checked_at'], __('media.catalog_note'))];
        if ($result['products']) {
            foreach ($result['products'] as $product) {
                $lines[] = '- '.$product['title']
                    .($product['price_toman'] ? ' — '.number_format($product['price_toman']).' تومان' : '')
                    .($product['seller'] ? ' — فروشنده: '.$product['seller'] : '')
                    .($product['available'] === false ? ' — ناموجود' : '')
                    .($product['url'] ? "\n  ".$product['url'] : '');
            }
        } else {
            $lines[] = mb_strimwidth($result['message'], 0, 1500, '…');
        }

        return $body."\n\n".implode("\n", $lines);
    }

    /** Direct human answer when the model cannot answer: only the
     *  sentences that answer the question, as plain prose. Never a
     *  quoted chunk, never "based on source ... [1]"; the article or
     *  tutorial card below the answer is the read-more suggestion and
     *  the compact source list stays under it. */
    private function directAnswer(string $q, array $ref): string
    {
        $text = PersianText::clean($ref['text']);
        $text = preg_replace('/^#{1,6}\s+/mu', '', $text);
        $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/u', '$1', $text);
        $stop = explode(' ', 'و یا از به را در با برای یک چیست چه چیه است قانون ماده درباره شرایط طبق آیا هست که اگه اگر بشه شود میشه چطور چگونه');
        $words = array_values(array_diff(array_unique(PersianText::tokens($q)), $stop));
        $sentences = preg_split('/(?<=[.؟!؛])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $scored = [];
        foreach ($sentences as $i => $sentence) {
            $sentence = trim(preg_replace('/^(مقاله|آموزش)\s*[:：]\s*/u', '', trim($sentence)));
            if (mb_strlen($sentence) < 12) {
                continue;
            }
            $tokens = array_unique(PersianText::tokens($sentence));
            $scored[] = ['i' => $i, 's' => $sentence, 'n' => count(array_intersect($words, $tokens))];
        }
        $picked = collect($scored)->filter(fn ($x) => $x['n'] > 0)->sortByDesc('n')->take(3)->sortBy('i');
        if ($picked->isEmpty()) {
            $picked = collect($scored)->take(2);
        }
        $body = $picked->map(fn ($x) => $x['s'])->implode(' ');

        return $this->cleanHumanAnswer(mb_strimwidth($body, 0, 700, '…'));
    }

    /** Strip raw citation machinery from a model answer: sources are
     *  shown compactly under the answer, so the text itself reads like
     *  a person explaining, with no [n] markers and no source preamble. */
    private function cleanHumanAnswer(string $answer): string
    {
        $answer = preg_replace('/\[\d+\]/u', '', $answer);
        $answer = preg_replace('/^\s*(بر اساس منبع|براساس منبع|طبق منبع)\s*«[^»]*»\s*[:：]?\s*/mu', '', $answer);
        $answer = preg_replace('/^>\s*/mu', '', $answer);
        $answer = preg_replace('/[ \t]{2,}/u', ' ', $answer);
        $answer = preg_replace('/\s+([.،؛؟!])/u', '$1', $answer);

        return trim($answer);
    }

    /** Put the topic image inside the answer text, right after the
     *  first paragraph, like a person showing a picture while
     *  explaining. The card below keeps title, summary and link; the
     *  image is removed from the card so it never appears twice.
     *  Video stays in its card under the text, playable in place. */
    private function withInlineImage(string $body, array &$refs): string
    {
        foreach ($refs as &$ref) {
            $media = $ref['media'] ?? null;
            $url = ($media['type'] ?? null) === 'image' ? ($media['image_url'] ?? '') : '';
            if (! $url || ! preg_match('#^(https?://|/(?!/))#', $url)) {
                continue;
            }
            $alt = trim(str_replace(['[', ']', '(', ')'], '', (string) ($media['title'] ?? $ref['title'] ?? '')));
            $image = '!['.$alt.']('.$url.')';
            $parts = preg_split('/\n{2,}/u', $body, 2);
            $body = count($parts) > 1 ? $parts[0]."\n\n".$image."\n\n".$parts[1] : $body."\n\n".$image;
            $ref['media'] = null;
            break;
        }
        unset($ref);

        return $body;
    }
}
