<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class VectorSearch
{
    public function __construct(private ModelGateway $api) {}

    public function profile(LegalSetting $bot): string
    {
        $dimensions = (int) config('legal.embedding.dimensions', 0);

        return hash('sha256', $bot->embedding_provider.'|'.$bot->embedding_model.'|'.config('legal.providers.'.$bot->embedding_provider.'.url').($dimensions > 0 ? '|dim='.$dimensions : ''));
    }

    public function embed(LegalSetting $bot, array $texts): array
    {
        $texts = array_values(array_map(fn ($t) => trim((string) $t) !== '' ? (string) $t : ' ', $texts));
        $cache = app(KnowledgeCache::class);
        if ($cache->enabled($bot)) {
            // Duplicate text (in this batch or from earlier indexing)
            // is never re-sent to the provider.
            $out = [];
            $misses = [];
            foreach ($texts as $i => $text) {
                $hit = $cache->embedding($bot, $text);
                if ($hit !== null) {
                    $out[$i] = $hit;
                } else {
                    $misses[$text][] = $i;
                }
            }
            if ($misses) {
                $bot->rag_cache = false;
                try {
                    $fresh = $this->embed($bot, array_keys($misses));
                } finally {
                    $bot->rag_cache = true;
                }
                foreach (array_keys($misses) as $n => $text) {
                    $cache->storeEmbedding($bot, $text, $fresh[$n]);
                    foreach ($misses[$text] as $i) {
                        $out[$i] = $fresh[$n];
                    }
                }
            }
            ksort($out);

            return array_values($out);
        }
        try {
            return $this->embedOnce($bot, $texts);
        } catch (RuntimeException $e) {
            // AvalAI/OpenAI-compatible providers return 400 when a batch or a
            // single input exceeds the model limit (some embedding models cap
            // input at 1024 tokens): split the batch, then the text itself.
            if (! str_contains($e->getMessage(), 'HTTP 400')) {
                throw $e;
            }
            if (count($texts) > 1) {
                $half = (int) ceil(count($texts) / 2);

                return array_merge($this->embed($bot, array_slice($texts, 0, $half)), $this->embed($bot, array_slice($texts, $half)));
            }
            $text = $texts[0];
            if (mb_strlen($text) > 200) {
                $mid = (int) (mb_strlen($text) / 2);
                $parts = $this->embed($bot, [mb_substr($text, 0, $mid), mb_substr($text, $mid)]);
                $avg = [];
                foreach ($parts[0] as $i => $v) {
                    $avg[$i] = ($v + $parts[1][$i]) / 2;
                }
                $norm = sqrt(array_sum(array_map(fn ($n) => $n * $n, $avg))) ?: 1;

                return [array_map(fn ($n) => $n / $norm, $avg)];
            }
            throw $e;
        }
    }

    /**
     * Embed several batches with bounded concurrency. Any pool failure
     * falls back to sequential embed() per batch (retry/backoff and
     * 400-splitting live there), so speed never costs correctness.
     *
     * @param  array<int, array<int, string>>  $batches
     * @return array<int, array<int, array<int, float>>>
     */
    public function embedBatches(LegalSetting $bot, array $batches): array
    {
        $batches = array_values(array_map(
            fn ($texts) => array_values(array_map(fn ($t) => trim((string) $t) !== '' ? (string) $t : ' ', $texts)),
            $batches
        ));
        if (count($batches) <= 1 || app(KnowledgeCache::class)->enabled($bot)
            || EngineSettings::embedding($bot) === 'python-provider') {
            return array_map(fn ($texts) => $this->embed($bot, $texts), $batches);
        }
        try {
            $responses = $this->api->embeddingsPool(
                $bot->embedding_provider,
                array_map(fn ($texts) => ['model' => $bot->embedding_model, 'input' => $texts, 'encoding_format' => 'float'], $batches),
                app(ProviderResolver::class)->resolve($bot, 'embedding', $bot->embedding_provider)
            );
            $out = [];
            foreach ($batches as $i => $texts) {
                $out[$i] = $this->parseEmbeddings($bot, $texts, $responses[$i]);
            }

            return $out;
        } catch (\Throwable) {
            return array_map(fn ($texts) => $this->embed($bot, $texts), $batches);
        }
    }

    private function embedOnce(LegalSetting $bot, array $texts): array
    {
        if (EngineSettings::embedding($bot) === 'python-local') {
            try {
                return app(PythonWorker::class)->embed($bot, $texts);
            } catch (\Throwable $e) {
                app(ErrorRecorder::class)->record('local-embedding', $e);
            }
        }
        if (EngineSettings::embedding($bot) === 'python-provider') {
            try {
                $result = app(PythonWorker::class)->embedProvider($bot, $texts);
                $rows = array_map(fn ($v) => ['embedding' => $v], $result['embeddings'] ?? []);

                return $this->parseEmbeddingRows($bot, $texts, $rows, (int) ($result['usage_tokens'] ?? 0));
            } catch (\Throwable $e) {
                // Same provider/model on the Laravel path below, so the
                // fallback vectors stay in the same space; never silent.
                app(ErrorRecorder::class)->record('embedding', $e, $bot->id);
                if (! EngineSettings::fallback($bot)) {
                    throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
                }
            }
        }
        $response = $this->api->request($bot->embedding_provider, '/embeddings', ['model' => $bot->embedding_model, 'input' => $texts, 'encoding_format' => 'float'], false, app(ProviderResolver::class)->resolve($bot, 'embedding', $bot->embedding_provider));

        return $this->parseEmbeddings($bot, $texts, $response);
    }

    private function parseEmbeddings(LegalSetting $bot, array $texts, $response): array
    {
        return $this->parseEmbeddingRows($bot, $texts, $response->json('data'),
            (int) ($response->json('usage.total_tokens') ?? $response->json('usage.prompt_tokens') ?? 0));
    }

    private function parseEmbeddingRows(LegalSetting $bot, array $texts, $rows, int $tokens): array
    {
        try {
            if (! $tokens) {
                $tokens = (int) ceil(array_sum(array_map(fn ($t) => mb_strlen($t), $texts)) / 4);
            }
            $price = config('legal.prices.'.$bot->embedding_provider, []);
            app(UsageRecorder::class)->record($bot, 'embedding', $bot->embedding_provider, $bot->embedding_model,
                0, 0, $tokens, $tokens * ($price['embedding'] ?? 0) / 1000, ['texts' => count($texts), 'key_owner' => app(ProviderResolver::class)->keyOwner($bot, 'embedding', $bot->embedding_provider)]);
        } catch (\Throwable) {
        }
        if (! is_array($rows) || count($rows) !== count($texts)) {
            throw new RuntimeException('Invalid embeddings');
        }
        $out = [];
        foreach ($rows as $i => $row) {
            $v = $row['embedding'] ?? [];
            if (! $v || ! is_array($v) || ! array_is_list($v) || count($v) > 8192 || count(array_filter($v, 'is_numeric')) !== count($v)) {
                throw new RuntimeException('Invalid vector');
            }
            $norm = sqrt(array_sum(array_map(fn ($n) => $n * $n, $v)));
            if (! $norm || ! is_finite($norm)) {
                throw new RuntimeException('Invalid norm');
            }
            $out[$row['index'] ?? $i] = array_map(fn ($n) => $n / $norm, $v);
        }
        ksort($out);
        if (! array_is_list($out) || count($out) !== count($texts)) {
            throw new RuntimeException('Invalid indices');
        }

        return $out;
    }

    /** Attach decoded media pointer; media shows only above the
     *  relevance threshold so a wrong image never reaches the user. */
    public static function withMedia(array $row): array
    {
        $media = json_decode((string) ($row['media_meta'] ?? ''), true);
        unset($row['media_meta']);
        if (is_array($media) && (float) ($row['score'] ?? 0) >= (float) config('legal.media.min_score', 0.55)) {
            $row['media'] = $media;
        }

        return $row;
    }

    public function find(LegalSetting $bot, string $query, int $limit = 8): array
    {
        return $this->findDetailed($bot, $query, $limit)['refs'];
    }

    /**
     * Hybrid retrieval: semantic (pgvector / SQLite cosine) plus
     * Persian-normalized text search in the same database, fused with
     * reciprocal-rank fusion. Tenant/bot filters live inside both
     * queries. Returns refs plus per-stage timings for the panel and
     * usage log; no query text or secret is ever recorded.
     *
     * @return array{refs: array<int, array>, timings: array<string, int>}
     */
    public function findDetailed(LegalSetting $bot, string $query, int $limit = 20, bool $preview = false, array $filters = [], ?float $thresholdOverride = null): array
    {
        $started = hrtime(true);
        $timings = ['embedding_ms' => 0, 'retrieval_ms' => 0, 'rerank_ms' => 0, 'total_ms' => 0];
        $metadata = app(MetadataFilter::class);
        // Explicit panel filters win; otherwise deterministic
        // detection from known field values in the question.
        $appliedFilters = $filters ?: $metadata->detect($bot, $query);
        $threshold = $thresholdOverride ?? $this->abstainThreshold($bot);
        $makeBase = function (array $withFilters) use ($bot, $metadata) {
            $query = DB::table('knowledge_chunks as k')->join('legal_sources as s', 's.id', '=', 'k.source_id')
                ->where('s.bot_id', $bot->id)->where('s.active', true)->where('s.index_state', 'ready')
                ->where('k.profile', $this->profile($bot));
            if (Schema::hasColumn('knowledge_chunks', 'enabled')) {
                $query->where('k.enabled', true);
            }
            if (Schema::hasColumn('legal_sources', 'archived_at')) {
                $query->whereNull('s.archived_at');
            }
            if (Schema::hasColumn('knowledge_qas', 'valid_until')) {
                // Expired prepared answers never reach the visitor.
                $query->whereNotExists(function ($exists) {
                    $exists->select(DB::raw(1))->from('knowledge_qas as qa')
                        ->whereColumn('qa.id', 'k.qa_id')
                        ->whereNotNull('qa.valid_until')->where('qa.valid_until', '<', now()->toDateString());
                });
            }
            if ($withFilters || $metadata->enabled($bot)) {
                $metadata->apply($query, $bot, $withFilters);
            }

            return $query;
        };
        $base = fn () => $makeBase($appliedFilters);
        if (! $base()->exists() && ! $makeBase([])->exists()) {
            $timings['total_ms'] = $this->elapsedMs($started);

            return ['refs' => [], 'timings' => $timings,
                'metadata_filter' => ['applied' => $appliedFilters, 'fallback' => false],
                'threshold' => $threshold];
        }
        $embedStarted = hrtime(true);
        $vector = $this->embed($bot, [$query])[0];
        $timings['embedding_ms'] = $this->elapsedMs($embedStarted);

        // Python search engine (docs/engine-spec-fa.md): Laravel reads
        // tenant-filtered candidates, Python does hybrid fusion, rerank
        // and abstention. Any worker failure falls back to Laravel below.
        if (EngineSettings::search($bot) === 'python') {
            try {
                $rows = $base()->addSelect([...$this->columns(), 'k.embedding'])
                    ->when(Schema::hasColumn('knowledge_chunks', 'search_text'),
                        fn ($q) => $q->addSelect('k.search_text'))
                    ->limit((int) config('legal.indexing.python_search_candidates', 2000))->get()
                    ->map(function ($row) {
                        $data = $this->shape($row, true);
                        $data['embedding'] = is_string($row->embedding)
                            ? json_decode($row->embedding, true) : $row->embedding;
                        $data['search_text'] = $row->search_text ?? null;
                        unset($data['media_meta']);

                        return $data;
                    })->all();
                $result = app(PythonWorker::class)->search($bot, $query, $rows, $vector,
                    $limit, $threshold, $preview || (bool) ($bot->rag_hybrid ?? true),
                    $preview || (bool) ($bot->rag_rerank ?? true));
                $refs = array_map(fn ($ref) => self::withMedia($ref), $result['refs'] ?? []);
                $timings['retrieval_ms'] = $this->elapsedMs($retrievalStarted ?? $started);
                $timings['total_ms'] = $this->elapsedMs($started);
                if (! $preview && $refs) {
                    try { app(KnowledgeLoop::class)->recordHits($refs); } catch (\Throwable) {}
                }

                return ['refs' => $refs, 'timings' => $timings,
                    'metadata_filter' => ['applied' => $appliedFilters, 'fallback' => false],
                    'threshold' => $threshold, 'engine_used' => 'python'];
            } catch (\Throwable $e) {
                app(ErrorRecorder::class)->record('engine-search', $e, $bot->id);
                if (! EngineSettings::fallback($bot)) {
                    throw $e;
                }
            }
        }
        $retrievalStarted = hrtime(true);
        // Opt-in per bot (panel toggle): off = the exact old
        // semantic-only path. The panel retrieval test previews the
        // hybrid path without enabling it for visitors.
        $hybrid = $preview || (bool) ($bot->rag_hybrid ?? false);
        $run = function (callable $scope) use ($hybrid, $limit, $preview, $bot, $vector, $query, $threshold) {
            $semantic = $this->semanticCandidates($scope, $vector, $hybrid ? max($limit, 20) : $limit, $preview || (bool) ($bot->rag_parent_context ?? false), $threshold);
            $text = $hybrid ? $this->textCandidates($scope, $query, max($limit, 20), $preview || (bool) ($bot->rag_parent_context ?? false)) : [];
            $refs = $this->fuse($semantic, $text, $query);
            if ($preview || (bool) ($bot->rag_rerank ?? false)) {
                $refs = app(LawSearch::class)->rerank($refs, $query);
            }
            if ($threshold > 0.45) {
                // A raised per-bot threshold also gates weak text-only
                // refs; exact identifiers (codes/article numbers) stay.
                $refs = array_values(array_filter($refs,
                    fn ($ref) => ! empty($ref['exact_identifier']) || max((float) ($ref['semantic_score'] ?? 0), (float) ($ref['text_score'] ?? 0)) >= $threshold));
            }

            return $refs;
        };
        $refs = $run($base);
        // Empty under a metadata filter: retry unfiltered, but the
        // fallback is explicit in the result and the panel report —
        // never a silent unfiltered answer.
        $fallback = false;
        if (! $refs && $appliedFilters) {
            $refs = $run(fn () => $makeBase([]));
            $fallback = true;
        }
        $timings['retrieval_ms'] = $this->elapsedMs($retrievalStarted);
        $timings['rerank_ms'] = 0;
        $timings['total_ms'] = $this->elapsedMs($started);
        $refs = array_slice($refs, 0, $limit);
        if (! $preview && $refs) {
            try {
                app(KnowledgeLoop::class)->recordHits($refs);
            } catch (\Throwable) {
            }
        }

        return ['refs' => $refs, 'timings' => $timings,
            'metadata_filter' => ['applied' => $appliedFilters, 'fallback' => $fallback],
            'threshold' => $threshold];
    }

    /** Per-bot abstention threshold; null keeps the fixed 0.45. */
    public function abstainThreshold(LegalSetting $bot): float
    {
        $value = $bot->rag_abstain_threshold ?? null;

        return $value === null ? 0.45 : max(0.0, min(1.0, (float) $value));
    }

    private function elapsedMs(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }

    /** @return array<int, string> */
    private function columns(): array
    {
        $columns = ['k.id as chunk_id', 's.id as source_id', 's.title', 's.url', 's.source_type',
            'k.excerpt as child_text', 'k.media_meta', 'k.tutorial_id', 'k.tutorial_step_id',
            'k.step_position', 'k.article_id', 'k.qa_id', 's.updated_at as source_updated_at'];
        if (Schema::hasColumn('knowledge_chunks', 'parent_text')) {
            $columns[] = 'k.parent_text';
        }
        if (Schema::hasColumn('knowledge_chunks', 'chunk_index')) {
            $columns[] = 'k.chunk_index';
        }
        if (Schema::hasColumn('knowledge_chunks', 'catalog_item_id')) {
            $columns[] = 'k.catalog_item_id';
        }
        foreach (['heading_path', 'char_start', 'char_end'] as $column) {
            if (Schema::hasColumn('knowledge_chunks', $column)) {
                $columns[] = 'k.'.$column;
            }
        }

        return $columns;
    }

    private function shape(object $row, bool $parentContext = false): array
    {
        $data = (array) $row;
        $child = (string) ($data['child_text'] ?? '');
        // Parent context for the model/citation; old chunks without a
        // parent fall back to the chunk itself (no forced re-index).
        $data['text'] = $parentContext && trim((string) ($data['parent_text'] ?? '')) !== '' ? (string) $data['parent_text'] : $child;
        unset($data['parent_text'], $data['embedding']);

        return $data;
    }

    private function semanticCandidates(callable $base, array $vector, int $limit, bool $parentContext = false, float $threshold = 0.45): array
    {
        $rows = $base();
        if (DB::getDriverName() === 'pgsql') {
            $rows->selectRaw('1 - (k.embedding <=> ?::vector) as semantic_score', [json_encode($vector)]);
        } elseif (! method_exists(DB::connection()->getPdo(), 'sqliteCreateFunction')) {
            return $rows->addSelect([...$this->columns(), 'k.embedding'])->get()
                ->map(function ($row) use ($vector) {
                    $data = json_decode($row->embedding, true);
                    $row->semantic_score = is_array($data) && count($data) === count($vector)
                        ? array_sum(array_map(fn ($n, $i) => $n * $vector[$i], $data, array_keys($data)))
                        : -1;

                    return $row;
                })
                ->filter(fn ($row) => $row->semantic_score >= $threshold)
                ->sortByDesc('semantic_score')->take($limit)
                ->map(fn ($row) => $this->shape($row, $parentContext))->values()->all();
        } else {
            DB::connection()->getPdo()->sqliteCreateFunction('vector_similarity', static function ($value) use ($vector) {
                $data = json_decode($value, true);
                if (! is_array($data) || count($data) !== count($vector)) {
                    return -1;
                }
                $score = 0;
                foreach ($data as $i => $n) {
                    $score += $n * $vector[$i];
                }

                return $score;
            }, 1);
            $rows->selectRaw('vector_similarity(k.embedding) as semantic_score');
        }

        return $rows->addSelect($this->columns())->orderByDesc('semantic_score')->limit($limit)->get()
            ->filter(fn ($row) => $row->semantic_score >= $threshold)
            ->map(fn ($row) => $this->shape($row, $parentContext))->values()->all();
    }

    /**
     * Text candidates for exact codes, proper names and article
     * numbers — where semantic search alone is weak. PostgreSQL uses
     * the tsvector index on normalized search_text; SQLite/local mode
     * falls back to LIKE + PHP overlap scoring. A candidate must
     * share enough query terms (or an exact identifier) so no-answer
     * questions still abstain.
     */
    private function textCandidates(callable $base, string $query, int $limit, bool $parentContext = false): array
    {
        $tokens = array_values(array_unique(array_filter(
            PersianText::tokens($query),
            fn ($token) => mb_strlen($token) >= 2
        )));
        if (! $tokens) {
            return [];
        }
        $hasSearchText = Schema::hasColumn('knowledge_chunks', 'search_text');
        $rows = $base()->addSelect($this->columns());
        if ($hasSearchText) {
            $rows->addSelect('k.search_text');
        }
        if (DB::getDriverName() === 'pgsql') {
            $expression = $hasSearchText
                ? "to_tsvector('simple', coalesce(nullif(k.search_text, ''), k.excerpt))"
                : "to_tsvector('simple', k.excerpt)";
            $tsQuery = implode(' | ', array_map(fn ($token) => preg_replace('/[^\p{L}\p{N}]/u', '', $token), $tokens));
            $rows->selectRaw("ts_rank($expression, to_tsquery('simple', ?)) as text_rank", [$tsQuery])
                ->whereRaw("$expression @@ to_tsquery('simple', ?)", [$tsQuery])
                ->orderByDesc('text_rank')->limit($limit * 2);
        } else {
            $rows->where(function ($where) use ($tokens, $hasSearchText) {
                foreach ($tokens as $token) {
                    $where->orWhere('k.excerpt', 'like', '%'.$token.'%')
                        ->orWhere('s.title', 'like', '%'.$token.'%');
                    if ($hasSearchText) {
                        $where->orWhere('k.search_text', 'like', '%'.$token.'%');
                    }
                }
            })->limit($limit * 4);
        }

        return $rows->get()
            ->map(function ($row) use ($tokens, $query, $parentContext) {
                $data = $this->shape($row, $parentContext);
                $haystack = PersianText::normalize(($data['title'] ?? '').' '.($row->search_text ?? '').' '.($data['child_text'] ?? ''));
                $present = array_filter($tokens, fn ($token) => str_contains($haystack, $token));
                $data['text_score'] = count($present) / max(1, count($tokens));
                $data['exact_identifier'] = $this->hasExactIdentifier($query, $haystack);

                return $data;
            })
            ->filter(fn ($row) => $row['exact_identifier'] || $row['text_score'] >= 0.6)
            ->sortByDesc(fn ($row) => ($row['exact_identifier'] ? 1 : 0) + $row['text_score'])
            ->take($limit)->values()->all();
    }

    private function hasExactIdentifier(string $query, string $normalizedPassage): bool
    {
        $normalizedQuery = PersianText::normalize($query);
        foreach (['/ماده\s*([0-9]+)/u', '/\b([a-z]+[-_][0-9]+)\b/u', '/\b([a-z]{2,}[0-9]+)\b/u'] as $pattern) {
            if (preg_match_all($pattern, $normalizedQuery, $matches)) {
                foreach ($matches[0] as $identifier) {
                    if (str_contains($normalizedPassage, trim($identifier))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /** Reciprocal-rank fusion of the semantic and text candidate lists. */
    private function fuse(array $semantic, array $text, string $query): array
    {
        $merged = [];
        foreach ($semantic as $rank => $row) {
            $row['semantic_score'] = (float) ($row['semantic_score'] ?? 0);
            $row['text_score'] = 0.0;
            $row['rrf_score'] = 1 / (60 + $rank + 1);
            $merged[$row['chunk_id']] = $row;
        }
        foreach ($text as $rank => $row) {
            $key = $row['chunk_id'];
            if (isset($merged[$key])) {
                $merged[$key]['text_score'] = (float) ($row['text_score'] ?? 0);
                $merged[$key]['exact_identifier'] = (bool) ($row['exact_identifier'] ?? false);
                $merged[$key]['rrf_score'] += 1 / (60 + $rank + 1);
            } else {
                $row['semantic_score'] = 0.0;
                $row['rrf_score'] = 1 / (60 + $rank + 1);
                $merged[$key] = $row;
            }
        }
        $refs = array_values($merged);
        foreach ($refs as &$ref) {
            // Keep `score` in the old 0..1 relevance range for media
            // thresholds; ranking uses rrf_score + rerank signals.
            $ref['score'] = max((float) $ref['semantic_score'], (float) $ref['text_score']);
            $ref = self::withMedia($ref);
        }
        unset($ref);

        return collect($refs)->sortByDesc('rrf_score')->values()->all();
    }
}
