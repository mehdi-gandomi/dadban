<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Contract v3 client for the optional Python knowledge worker.
 * Laravel owns data/tenant/plans; every call carries org+bot+cost cap+
 * deadline. Any failure throws so callers fall back to Laravel paths.
 */
class PythonWorker
{
    public const CONTRACT = 'rag-contract-v3';

    public function call(LegalSetting $bot, string $path, array $payload): array
    {
        $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
        $response = Http::timeout(60)->connectTimeout(5)->post($url.$path, array_merge([
            'organization_id' => (int) ($bot->organization_id ?? 0) ?: (int) $bot->id,
            'bot_id' => (int) $bot->id,
            'cost_cap' => (float) ($bot->rag_graph_cost_cap ?? 0),
            'deadline_ms' => 30000,
        ], $payload));
        if (! $response->successful() || $response->json('contract') !== self::CONTRACT) {
            throw new RuntimeException('python worker: '.($response->json('message_fa') ?? $response->status()));
        }

        return $response->json();
    }

    public function health(): array
    {
        try {
            $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
            $r = Http::timeout(5)->connectTimeout(2)->get($url.'/health');

            return ['ok' => $r->successful(), 'contract' => $r->json('contract'),
                'capabilities' => $r->json('capabilities') ?? []];
        } catch (\Throwable) {
            return ['ok' => false, 'contract' => null, 'capabilities' => []];
        }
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
}
