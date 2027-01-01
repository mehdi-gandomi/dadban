<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Contract v4 client for the Python knowledge worker
 * (docs/engine-spec-fa.md). Laravel owns data/tenant/plans/panel; every
 * call carries org+bot+cost cap+deadline. Any failure throws so callers
 * fall back to Laravel paths and record the error — never silent.
 */
class PythonWorker
{
    public const CONTRACT = 'rag-contract-v4';

    public function call(LegalSetting $bot, string $path, array $payload, int $timeout = 60): array
    {
        $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
        $response = Http::timeout($timeout)->connectTimeout(5)->post($url.$path, array_merge([
            'organization_id' => (int) ($bot->organization_id ?? 0) ?: (int) $bot->id,
            'bot_id' => (int) $bot->id,
            'cost_cap' => (float) ($bot->rag_graph_cost_cap ?? 0),
            'deadline_ms' => $timeout * 1000,
        ], $payload));
        if (! $response->successful() || $response->json('contract') !== self::CONTRACT) {
            throw new RuntimeException('python worker: '.($response->json('message_fa') ?? $response->status()));
        }

        return $response->json();
    }

    /** Health + MinerU state + latency, for the engine panel. */
    public function health(): array
    {
        $started = hrtime(true);
        try {
            $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
            $r = Http::timeout(5)->connectTimeout(2)->get($url.'/health');

            return ['ok' => $r->successful() && $r->json('contract') === self::CONTRACT,
                'contract' => $r->json('contract'),
                'capabilities' => $r->json('capabilities') ?? [],
                'mineru' => $r->json('mineru') ?? [],
                'latency_ms' => (int) round((hrtime(true) - $started) / 1_000_000)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'contract' => null, 'capabilities' => [],
                'mineru' => [], 'latency_ms' => (int) round((hrtime(true) - $started) / 1_000_000),
                'error' => $e->getMessage()];
        }
    }

    /** Connection test from the panel: health + a real tiny embed. */
    public function test(LegalSetting $bot): array
    {
        $health = $this->health();
        if (! $health['ok']) {
            return $health + ['message' => __('engines.test_worker_down')];
        }
        $started = hrtime(true);
        try {
            $this->embed($bot, ['تست اتصال موتور']);
            $health['embed_ms'] = (int) round((hrtime(true) - $started) / 1_000_000);
            $health['message'] = __('engines.test_ok');
        } catch (\Throwable $e) {
            $health['ok'] = false;
            $health['message'] = __('engines.test_failed').$e->getMessage();
        }

        return $health;
    }

    /** Local embedding via worker; throws on failure (caller falls back). */
    public function embed(LegalSetting $bot, array $texts): array
    {
        return $this->call($bot, '/embed', ['texts' => array_values($texts)])['embeddings'];
    }

    /** Local rerank order via worker; throws on failure. */
    public function rerankOrder(LegalSetting $bot, string $query, array $candidates): array
    {
        return $this->call($bot, '/rerank', ['query' => $query, 'candidates' => array_values($candidates)])['order'];
    }

    /** Document extraction via Python/MinerU; throws on failure. */
    public function extract(LegalSetting $bot, string $filename, string $bytes): array
    {
        $engine = EngineSettings::processing($bot);

        return $this->call($bot, '/extract', [
            'filename' => $filename,
            'content_b64' => base64_encode($bytes),
            'engine' => $engine === 'mineru' ? 'mineru' : 'auto',
            'mineru_tier' => EngineSettings::mineruTier($bot),
            'mineru_enabled' => EngineSettings::mineruEnabled($bot),
        ], 300);
    }

    /** Hybrid search in Python over Laravel-filtered candidates. */
    public function search(LegalSetting $bot, string $query, array $candidates, ?array $queryEmbedding, int $limit, float $threshold, bool $hybrid, bool $rerank): array
    {
        return $this->call($bot, '/search', [
            'query' => $query,
            'candidates' => array_values($candidates),
            'query_embedding' => $queryEmbedding,
            'limit' => $limit,
            'threshold' => $threshold,
            'hybrid' => $hybrid,
            'rerank' => $rerank,
        ], 30);
    }
}
