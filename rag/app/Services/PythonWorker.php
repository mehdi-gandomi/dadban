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

    /** Explicit MinerU model download / retry from the panel. The light
     *  Basic model also downloads automatically on first need; heavier
     *  tiers download only through this button. */
    public function mineruDownload(string $tier = 'basic'): array
    {
        try {
            $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
            $r = Http::timeout(10)->connectTimeout(2)->post($url.'/mineru/download', ['tier' => $tier]);

            return ['ok' => $r->successful(), 'mineru' => $r->json('mineru') ?? []];
        } catch (\Throwable $e) {
            return ['ok' => false, 'mineru' => [], 'error' => $e->getMessage()];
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
            // Test the embedding engine the panel actually selected.
            if (EngineSettings::embedding($bot) === 'python-provider') {
                $this->embedProvider($bot, ['تست اتصال موتور']);
            } else {
                $this->embed($bot, ['تست اتصال موتور']);
            }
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

    /**
     * Provider embedding via the Python worker: the same OpenAI-compatible
     * service + model the panel selected for this bot (AvalAI, Hormouz,
     * OpenAI or custom), so quality/dimension match the Laravel path.
     * The key travels only on the internal worker call and is never
     * returned, logged or shown in the panel.
     *
     * @return array{embeddings: array, dim: int, usage_tokens: int, latency_ms: int, model: string, provider: string}
     */
    public function embedProvider(LegalSetting $bot, array $texts): array
    {
        $service = app(ProviderResolver::class)->resolve($bot, 'embedding', $bot->embedding_provider);
        $config = $service?->config() ?? config('legal.providers.'.$bot->embedding_provider, []);
        $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');
        if (! HostUrl::isAllowedProviderUrl($url)
            || (! ($config['key'] ?? null) && ! in_array($bot->embedding_provider, ['custom', 'ollama', 'openwebui'], true))) {
            throw new RuntimeException('Missing key or secure endpoint');
        }
        $dimensions = (int) config('legal.embedding.dimensions', 0);

        return $this->call($bot, '/embed', [
            'texts' => array_values($texts),
            'mode' => 'provider',
            'provider' => (string) $bot->embedding_provider,
            'base_url' => $url,
            'model' => (string) $bot->embedding_model,
            'api_key' => $config['key'] ?? null,
            'dimensions' => $dimensions > 0 ? $dimensions : null,
            'retries' => max(0, min(5, (int) config('legal.embedding.retries', 2))),
            'backoff_ms' => max(0, (int) config('legal.embedding.retry_backoff_ms', 1000)),
            'price_per_1k' => (float) (config('legal.prices.'.$bot->embedding_provider.'.embedding') ?? 0),
        ], ModelGateway::embeddingTimeout());
    }

    /** Embedding service identity for the panel — never the key. */
    public function embeddingInfo(LegalSetting $bot): array
    {
        $service = app(ProviderResolver::class)->resolve($bot, 'embedding', $bot->embedding_provider);
        $config = $service?->config() ?? config('legal.providers.'.$bot->embedding_provider, []);
        $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');

        return [
            'provider' => (string) $bot->embedding_provider,
            'model' => (string) $bot->embedding_model,
            'base_url' => $url,
            'dimensions' => (int) config('legal.embedding.dimensions', 0) ?: null,
            'key_configured' => (bool) ($config['key'] ?? null),
        ];
    }

    /** Local rerank order via worker; throws on failure. */
    public function rerankOrder(LegalSetting $bot, string $query, array $candidates): array
    {
        return $this->call($bot, '/rerank', ['query' => $query, 'candidates' => array_values($candidates)])['order'];
    }

    /** Document extraction via Python/MinerU; throws on failure. */
    public function extract(LegalSetting $bot, string $filename, string $bytes, ?string $engineOverride = null): array
    {
        $engine = $engineOverride ?: EngineSettings::processing($bot);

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
