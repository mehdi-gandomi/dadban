<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Panel-facing LLM management. API keys live only in .env; this service
 * exposes configured/not-configured status and never returns key values.
 */
class LlmAdminService
{
    public const PROVIDERS = [
        'avalai' => 'AvalAI (پیش‌فرض)',
        'openai' => 'OpenAI',
        'custom' => 'OpenAI-compatible (base URL سفارشی)',
        'openwebui' => 'Open WebUI',
        'dify' => 'Dify',
        'ollama' => 'Ollama محلی (embedding)',
    ];

    /** @return array<int, array{key:string,label:string,url:?string,configured:bool}> */
    public function providers(): array
    {
        $rows = [];
        foreach (self::PROVIDERS as $key => $label) {
            $config = config("legal.providers.$key", []);
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'url' => $config['url'] ?? null,
                // Local providers need no key; others are configured only
                // when both endpoint and key exist in .env.
                'configured' => in_array($key, ['custom', 'ollama'], true)
                    ? (bool) ($config['url'] ?? null)
                    : (bool) (($config['url'] ?? null) && ($config['key'] ?? null)),
            ];
        }

        return $rows;
    }

    /** @return array{ok:bool,message:string,latency_ms:int} */
    public function testConnection(string $provider): array
    {
        if (! isset(self::PROVIDERS[$provider])) {
            return ['ok' => false, 'message' => 'ارائه‌دهنده ناشناخته', 'latency_ms' => 0];
        }
        $config = config("legal.providers.$provider", []);
        $url = rtrim((string) ($config['url'] ?? ''), '/');
        if (! $url || (! ($config['key'] ?? null) && ! in_array($provider, ['custom', 'ollama'], true))) {
            return ['ok' => false, 'message' => 'کلید یا آدرس در .env تنظیم نشده', 'latency_ms' => 0];
        }
        if (! preg_match('~^https://|^http://(?:localhost|127\.0\.0\.1)(?::\d+)?(?:/|$)~i', $url)) {
            return ['ok' => false, 'message' => 'فقط HTTPS یا localhost مجاز است', 'latency_ms' => 0];
        }

        $start = microtime(true);
        try {
            $client = Http::timeout(10)->connectTimeout(4);
            if ($config['key'] ?? null) {
                $client->withToken($config['key']);
            }
            $path = $provider === 'dify' ? '/parameters' : '/models';
            $response = $client->get($url.$path);
            $latency = (int) round((microtime(true) - $start) * 1000);

            return $response->successful()
                ? ['ok' => true, 'message' => 'اتصال موفق', 'latency_ms' => $latency]
                : ['ok' => false, 'message' => 'پاسخ خطا از ارائه‌دهنده ('.$response->status().')', 'latency_ms' => $latency];
        } catch (Throwable) {
            return ['ok' => false, 'message' => 'اتصال برقرار نشد', 'latency_ms' => (int) round((microtime(true) - $start) * 1000)];
        }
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
