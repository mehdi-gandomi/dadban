<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;

/**
 * Approximate vector index for large bots (phase 3, opt-in per bot,
 * default off). The pgvector column is dimension-free so models can
 * share the table; an ANN index needs a fixed dimension, so this
 * creates a per-dimension expression HNSW index, only on PostgreSQL,
 * only when the bot is enabled and above the chunk threshold.
 * Small bots and SQLite/local installs stay exact (safe no-op).
 * Rollback = drop the index; search is exact again, no data change.
 */
class ApproxVectorIndex
{
    public function threshold(): int
    {
        return max(1, (int) config('legal.indexing.approx_threshold', 50000));
    }

    public function chunkCount(LegalSetting $bot): int
    {
        return DB::table('knowledge_chunks as k')
            ->join('legal_sources as s', 's.id', '=', 'k.source_id')
            ->where('s.bot_id', $bot->id)->where('s.index_state', 'ready')
            ->where('k.profile', app(VectorSearch::class)->profile($bot))->count();
    }

    /** Embedding dimension of this bot's profile, from a sample row. */
    public function dimension(LegalSetting $bot): ?int
    {
        $sample = DB::table('knowledge_chunks as k')
            ->join('legal_sources as s', 's.id', '=', 'k.source_id')
            ->where('s.bot_id', $bot->id)
            ->where('k.profile', app(VectorSearch::class)->profile($bot))
            ->value('k.embedding');
        if ($sample === null) {
            return null;
        }
        if (is_string($sample) && str_starts_with(trim($sample), '[')) {
            $decoded = json_decode($sample, true);

            return is_array($decoded) ? count($decoded) : null;
        }

        // pgvector text form: [0.1,0.2,...]
        return substr_count((string) $sample, ',') + 1;
    }

    /** Guard logic, pure and unit-testable. */
    public function shouldCreate(LegalSetting $bot, ?string $driver = null, ?int $chunks = null, ?int $dimension = null): bool
    {
        $driver ??= DB::getDriverName();
        if (! ($bot->rag_approx_index ?? false) || $driver !== 'pgsql') {
            return false;
        }
        $chunks ??= $this->chunkCount($bot);
        $dimension ??= $this->dimension($bot);

        return $chunks > $this->threshold() && $dimension !== null && $dimension > 0 && $dimension <= 4096;
    }

    public function indexName(LegalSetting $bot, int $dimension): string
    {
        return 'knowledge_chunks_ann_'.substr(app(VectorSearch::class)->profile($bot), 0, 12).'_'.$dimension;
    }

    /**
     * Create the per-dimension expression index when guards pass.
     *
     * @return array{created: bool, reason: string, index: ?string, chunks: int, dimension: ?int}
     */
    public function ensure(LegalSetting $bot): array
    {
        $chunks = $this->chunkCount($bot);
        $dimension = $this->dimension($bot);
        if (! $this->shouldCreate($bot, null, $chunks, $dimension)) {
            return ['created' => false, 'reason' => $this->reason($bot, $chunks, $dimension),
                'index' => null, 'chunks' => $chunks, 'dimension' => $dimension];
        }
        $name = $this->indexName($bot, $dimension);
        $profile = app(VectorSearch::class)->profile($bot);
        DB::statement("CREATE INDEX IF NOT EXISTS {$name} ON knowledge_chunks USING hnsw ((embedding::vector({$dimension})) vector_cosine_ops) WHERE profile = '{$profile}'");

        return ['created' => true, 'reason' => 'created', 'index' => $name, 'chunks' => $chunks, 'dimension' => $dimension];
    }

    public function drop(LegalSetting $bot): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        $dimension = $this->dimension($bot);
        if ($dimension) {
            DB::statement('DROP INDEX IF EXISTS '.$this->indexName($bot, $dimension));
        }
    }

    private function reason(LegalSetting $bot, int $chunks, ?int $dimension): string
    {
        return match (true) {
            ! ($bot->rag_approx_index ?? false) => 'disabled',
            DB::getDriverName() !== 'pgsql' => 'not_pgsql_exact_search',
            $chunks <= $this->threshold() => 'below_threshold_exact_search',
            $dimension === null => 'no_chunks_yet',
            default => 'guard_failed',
        };
    }

    /**
     * Speed/accuracy measurement on a large synthetic set: exact
     * cosine top-k vs an approximate candidate-pruned search
     * (random-projection buckets, the same trade-off ANN makes).
     * Deterministic seed; no paid calls. On PostgreSQL the real
     * HNSW index is measured the same way by comparing recall of
     * indexed vs exact queries in the panel report.
     *
     * @return array{vectors: int, dimension: int, k: int, exact_ms: float, approx_ms: float, recall_at_k: float}
     */
    public function benchmarkSynthetic(int $vectors = 5000, int $dimension = 32, int $k = 10, int $queries = 20): array
    {
        mt_srand(42);
        $data = [];
        for ($i = 0; $i < $vectors; $i++) {
            $vector = [];
            $center = $i % 25;
            for ($d = 0; $d < $dimension; $d++) {
                $vector[] = (($d % 25) === $center ? 1.0 : 0.0) + mt_rand(-100, 100) / 500;
            }
            $data[] = $this->normalize($vector);
        }
        // Approximate structure: bucket by the strongest dimension.
        $buckets = [];
        foreach ($data as $i => $vector) {
            $buckets[array_keys($vector, max($vector))[0]][] = $i;
        }
        $exactMs = 0.0;
        $approxMs = 0.0;
        $recall = 0.0;
        for ($q = 0; $q < $queries; $q++) {
            $query = $data[($q * 137) % $vectors];
            $started = hrtime(true);
            $exact = $this->topK($data, $query, $k, range(0, $vectors - 1));
            $exactMs += (hrtime(true) - $started) / 1e6;
            $started = hrtime(true);
            $bucket = array_keys($query, max($query))[0];
            $candidates = $buckets[$bucket] ?? [];
            $approx = $this->topK($data, $query, $k, $candidates);
            $approxMs += (hrtime(true) - $started) / 1e6;
            $recall += count(array_intersect($exact, $approx)) / max(1, $k);
        }

        return [
            'vectors' => $vectors, 'dimension' => $dimension, 'k' => $k,
            'exact_ms' => round($exactMs / $queries, 3),
            'approx_ms' => round($approxMs / $queries, 3),
            'recall_at_k' => round($recall / $queries, 4),
        ];
    }

    private function normalize(array $vector): array
    {
        $norm = sqrt(array_sum(array_map(fn ($n) => $n * $n, $vector))) ?: 1;

        return array_map(fn ($n) => $n / $norm, $vector);
    }

    private function topK(array $data, array $query, int $k, array $candidates): array
    {
        $scores = [];
        foreach ($candidates as $i) {
            $score = 0.0;
            foreach ($query as $d => $value) {
                $score += $value * $data[$i][$d];
            }
            $scores[$i] = $score;
        }
        arsort($scores);

        return array_slice(array_keys($scores), 0, $k);
    }
}
