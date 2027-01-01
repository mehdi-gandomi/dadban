<?php

namespace App\Services;

use App\Models\AiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Panel-facing LLM management. API keys live only in .env; this service
 * exposes configured/not-configured status and never returns key values.
 */
class LlmAdminService
{
    public static function providersList(): array
    {
        return [
            'avalai' => __('ui.llm_admin_service.s1'),
            'openai' => 'OpenAI',
            'custom' => __('ui.llm_admin_service.s2'),
            'openwebui' => 'Open WebUI',
            'dify' => 'Dify',
            'ollama' => __('ui.llm_admin_service.s3'),
            'hormouz' => 'Hormouz',
        ];
    }

    /** @return array<int, array{key:string,label:string,url:?string,configured:bool}> */
    public function providers(): array
    {
        $rows = [];
        foreach (self::providersList() as $key => $label) {
            $config = config("legal.providers.$key", []);
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'url' => $config['url'] ?? null,
                // Local providers need no key; others are configured only
                // when both endpoint and key exist in .env.
                'configured' => in_array($key, ['custom', 'ollama', 'openwebui'], true)
                    ? (bool) ($config['url'] ?? null)
                    : (bool) (($config['url'] ?? null) && ($config['key'] ?? null)),
            ];
        }

        return $rows;
    }

    /** @return array{ok:bool,message:string,latency_ms:int} */
    public function testConnection(string $provider, ?AiService $service = null): array
    {
        if (! isset(self::providersList()[$provider])) {
            return ['ok' => false, 'message' => __('ui.llm_admin_service.s4'), 'latency_ms' => 0];
        }
        $config = $service?->config() ?? config("legal.providers.$provider", []);
        $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');
        if (! $url || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama', 'openwebui'], true))) {
            return ['ok' => false, 'message' => __('ui.llm_admin_service.s5'), 'latency_ms' => 0];
        }
        if (! HostUrl::isAllowedProviderUrl($url)) {
            return ['ok' => false, 'message' => __('ui.llm_admin_service.s6'), 'latency_ms' => 0];
        }

        $start = microtime(true);
        try {
            $client = Http::timeout(max(15, ModelGateway::embeddingTimeout()))->connectTimeout(10);
            if ($config['key'] ?? null) {
                $client->withToken($config['key']);
            }
            $path = $provider === 'dify' ? '/parameters' : '/models';
            $response = $client->get($url.$path);
            $latency = (int) round((microtime(true) - $start) * 1000);

            return $response->successful()
                ? ['ok' => true, 'message' => __('ui.llm_admin_service.s7'), 'latency_ms' => $latency]
                : ['ok' => false, 'message' => __('ui.llm_admin_service.s8').$response->status().')'.(in_array($response->status(), [401, 403], true) ? __('ui.llm_admin_service.s9') : ''), 'latency_ms' => $latency];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => __('ui.llm_admin_service.s10').$e->getMessage().')', 'latency_ms' => (int) round((microtime(true) - $start) * 1000)];
        }
    }

    /** Model ids from the provider's OpenAI-compatible GET /models, cached briefly. Keys never leave the server. @return array{ok:bool,models:array<int,string>,message:string,detail:?string} */
    public function models(string $provider, bool $refresh = false): array
    {
        if (! isset(self::providersList()[$provider]) || $provider === 'dify') {
            return ['ok' => false, 'models' => [], 'message' => __('ui.llm_admin_service.s11'), 'detail' => null];
        }
        $cacheKey = 'llm-models:'.$provider;
        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($provider) {
            $config = config("legal.providers.$provider", []);
            $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');
            if (! $url || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama', 'openwebui'], true))) {
                return ['ok' => false, 'models' => [], 'message' => __('ui.llm_admin_service.s12'), 'detail' => $url ?: __('ui.llm_admin_service.s13')];
            }
            if (! HostUrl::isAllowedProviderUrl($url)) {
                return ['ok' => false, 'models' => [], 'message' => __('ui.llm_admin_service.s14'), 'detail' => $url];
            }
            try {
                $client = Http::timeout(max(15, ModelGateway::embeddingTimeout()))->connectTimeout(10);
                if ($config['key'] ?? null) {
                    $client->withToken($config['key']);
                }
                $response = $client->get($url.'/models');
                if (! $response->successful()) {
                    return ['ok' => false, 'models' => [], 'message' => __('ui.llm_admin_service.s15'), 'detail' => $url.__('ui.llm_admin_service.s16').$response->status()];
                }
                $models = collect($response->json('data') ?? [])->pluck('id')->filter()->unique()->sort()->values()->all();

                return ['ok' => true, 'models' => $models, 'message' => count($models).__('ui.llm_admin_service.s17'), 'detail' => null];
            } catch (Throwable $e) {
                return ['ok' => false, 'models' => [], 'message' => __('ui.llm_admin_service.s18'), 'detail' => $url.'/models — '.$e->getMessage()];
            }
        });
    }

    /**
     * Knowledge collections of an Open Web UI service, for the panel
     * picker. GET {base}/v1/knowledge/ with the service key; any failure
     * returns an empty list (the picker then explains to save/test first)
     * instead of breaking the form. Keys never leave the server.
     *
     * @return array<string, string> collection id => name
     */
    public function knowledgeCollections(AiService $service): array
    {
        if ($service->type !== 'openwebui') {
            return [];
        }
        $config = $service->config();
        $url = rtrim((string) HostUrl::resolve($config['url'] ?? ''), '/');
        if (! $url || ! HostUrl::isAllowedProviderUrl($url)) {
            return [];
        }

        $cached = Cache::get('owui-knowledge:'.$service->id);
        if (is_array($cached) && $cached) {
            return $cached;
        }
        $collections = (function () use ($config, $url) {
            try {
                $client = Http::timeout(15)->connectTimeout(5);
                if ($config['key'] ?? null) {
                    $client->withToken($config['key']);
                }
                $response = $client->get($url.'/v1/knowledge/');
                if (! $response->successful()) {
                    return [];
                }
                $rows = $response->json();
                if (is_array($rows) && isset($rows['data']) && is_array($rows['data'])) {
                    $rows = $rows['data'];
                }
                if (! is_array($rows)) {
                    return [];
                }
                $out = [];
                foreach ($rows as $row) {
                    if (is_array($row) && filled($row['id'] ?? null)) {
                        $out[(string) $row['id']] = (string) ($row['name'] ?? $row['id']);
                    }
                }

                return $out;
            } catch (Throwable) {
                return [];
            }
        })();
        if ($collections) {
            Cache::put('owui-knowledge:'.$service->id, $collections, now()->addMinutes(5));
        }

        return $collections;
    }

    public function modelsForService(AiService $service, bool $refresh = false): array
    {
        $original = config('legal.providers.'.$service->type);
        config(['legal.providers.'.$service->type => $service->config()]);
        try {
            return $this->models($service->type, $refresh);
        } finally {
            config(['legal.providers.'.$service->type => $original]);
        }
    }

    /** Known AvalAI/OpenAI-compatible embedding model ids (docs.avalai.ir). */
    public const KNOWN_EMBEDDING_MODELS = [
        'text-embedding-3-small', 'text-embedding-3-large', 'text-embedding-ada-002',
        'text-embedding-v3', 'text-embedding-v4', 'nvidia_nim.bge-m3', 'bge-m3',
        'cohere-embed-v5-pro', 'cohere-embed-v5-fast', 'tongyi-embedding-vision-plus',
        'tongyi-embedding-vision-flash',
    ];

    public static function isEmbeddingModel(string $id): bool
    {
        return in_array(strtolower($id), self::KNOWN_EMBEDDING_MODELS, true)
            || (bool) preg_match('/embed|bge[-_.]|e5-|gte-|nomic|mxbai|jina|voyage|tongyi|gemini.*embedding/i', $id);
    }

    /**
     * Real AvalAI account credit via User API (personal aa- keys only).
     * The key itself is never returned or displayed.
     *
     * @return array{ok: bool, message: string, credit: ?string}
     */
    public function avalaiCredit(): array
    {
        $key = (string) (config('legal.providers.avalai.key') ?? '');
        if ($key === '') {
            return ['ok' => false, 'message' => __('ui.llm_management.avalai_no_key'), 'credit' => null];
        }
        if (! str_starts_with($key, 'aa-')) {
            return ['ok' => false, 'message' => __('ui.llm_management.avalai_personal_key'), 'credit' => null];
        }
        try {
            $response = Cache::remember('avalai_credit_'.hash('sha256', $key), 300, function () use ($key) {
                $res = Http::withToken($key)->timeout(10)->get('https://api.avalai.ir/user/v1/credit');

                return ['status' => $res->status(), 'json' => $res->json()];
            });
        } catch (Throwable) {
            return ['ok' => false, 'message' => __('ui.llm_management.avalai_unavailable'), 'credit' => null];
        }
        if (($response['status'] ?? 0) !== 200 || ! is_array($response['json'] ?? null)) {
            return ['ok' => false, 'message' => __('ui.llm_management.avalai_unavailable'), 'credit' => null];
        }
        $data = $response['json']['data'] ?? $response['json'];
        $credit = $data['credit'] ?? $data['balance'] ?? $data['amount'] ?? $data['irt_credit'] ?? null;
        if ($credit === null) {
            return ['ok' => false, 'message' => __('ui.llm_management.avalai_unavailable'), 'credit' => null];
        }

        return ['ok' => true, 'message' => __('ui.llm_management.avalai_credit'), 'credit' => is_numeric($credit) ? number_format((float) $credit) : (string) $credit];
    }

    /** Usage and cost grouped by provider/model for the panel. */
    public function usageByModel(int $days = 30): array
    {
        return DB::table('usage_events')
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('provider, model, count(*) as calls, sum(input_tokens) as input_tokens, sum(output_tokens) as output_tokens, sum(embedding_tokens) as embedding_tokens, sum(cost) as cost')
            ->groupBy('provider', 'model')
            ->orderByDesc('cost')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }
}
