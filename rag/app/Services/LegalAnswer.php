<?php

namespace App\Services;

use App\Models\LegalSetting;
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
        $emit ??= static function (string $delta) {};
        $intent = $this->intent($q);
        if ($intent === 'greeting') {
            $body = __('ui.legal_answer.s15').$settings->name.__('ui.legal_answer.s16');
            foreach (preg_split('/(?<=\s)/u', $body) as $word) {
                $emit($word);
            }

            return ['body' => $body, 'refs' => []];
        }
        if ($intent === 'about') {
            return ['body' => __('ui.legal_answer.s17').$settings->name.__('ui.legal_answer.s18'), 'refs' => []];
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
        $refs = $this->search->local($q, $settings->id);
        $warning = '';
        if ($external && $settings->embedding_model) {
            try {
                $semantic = $this->vectors->find($settings, $q);
                $refs = collect([$refs[0] ?? null, ...$semantic, ...array_slice($refs, 1)])->filter()->unique('text')->take(4)->values()->all();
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
        $refs = array_slice($this->search->rerank($refs, $q), 0, 4);
        if (! $refs) {
            return ['body' => $warning.__('ui.legal_answer.s23'), 'refs' => []];
        }
        $p = $settings->chatService?->config() ?? config('legal.providers.'.$settings->provider);
        if ($external && $settings->model && $p && $p['url'] && ($p['key'] || in_array($settings->provider, ['custom', 'ollama'], true))) {
            try {
                $answer = $this->gateway->chat($settings, $q, $refs, $user, $emit);
                if (is_string($answer) && trim($answer) !== '') {
                    // Sources are shown separately under the answer, so a
                    // model reply without [n] markers is still usable;
                    // discarding it used to dump the raw chunk instead.
                    // Only out-of-range markers are removed.
                    $answer = preg_replace_callback('/\[(\d+)\]/', fn ($m) => (int) $m[1] >= 1 && (int) $m[1] <= count($refs) ? $m[0] : '', $answer);

                    return ['body' => $warning.trim($answer), 'refs' => $refs];
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }
            // Model unavailable: fall through to the clean excerpt below.
        }

        $body = $warning.$this->excerptAnswer($q, $refs[0]);
        foreach (preg_split('/(?<=\s)/u', $body) as $word) {
            $emit($word);
        }

        return ['body' => $body, 'refs' => $refs];
    }

    /** Clean fallback when the model cannot answer: the most relevant
     *  sentences of the best source, quoted — never a raw chunk dump. */
    private function excerptAnswer(string $q, array $ref): string
    {
        $text = PersianText::clean($ref['text']);
        $stop = explode(' ', 'و یا از به را در با برای یک چیست چه چیه است قانون ماده درباره شرایط طبق آیا هست که اگه اگر بشه شود میشه');
        $words = array_values(array_diff(array_unique(PersianText::tokens($q)), $stop));
        $sentences = preg_split('/(?<=[.؟!؛])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $scored = [];
        foreach ($sentences as $i => $sentence) {
            $tokens = array_unique(PersianText::tokens($sentence));
            $scored[] = ['i' => $i, 's' => trim($sentence), 'n' => count(array_intersect($words, $tokens))];
        }
        $picked = collect($scored)->filter(fn ($x) => $x['n'] > 0)->sortByDesc('n')->take(3)->sortBy('i');
        if ($picked->isEmpty()) {
            $picked = collect($scored)->take(2);
        }
        $quote = $picked->map(fn ($x) => $x['s'])->implode(' ');
        $quote = mb_strimwidth($quote, 0, 700, '…');

        return __('ui.legal_answer.s25').$ref['title'].'» [1]:'."\n\n> ".$quote;
    }
}
