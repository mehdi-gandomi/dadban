<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Panel-facing voice provider management, mirroring LlmAdminService.
 * Keys live only in .env; this service exposes configured/not-configured
 * status and never returns key values. The active provider choice is
 * stored in app_settings and .env stays the fallback.
 */
class VoiceAdminService
{
    /** Price per minute in Toman, from provider docs; TinyASR is local. */
    public const PROVIDERS = [
        'tinyasr' => ['label' => 'TinyASR محلی (پیش‌فرض)', 'price_per_minute' => 0],
        'vajlabs-sync' => ['label' => 'واج‌لبز شور Sync (shur-sync-stt)', 'price_per_minute' => 200],
        'vajlabs-async' => ['label' => 'واج‌لبز ماهور Async (mahur-async-stt)', 'price_per_minute' => 833],
    ];

    public function activeProvider(): string
    {
        $stored = AppSetting::get('stt_provider');
        if ($stored !== null && isset(self::PROVIDERS[$stored])) {
            return $stored;
        }

        $env = strtolower(trim((string) config('legal.stt.provider', 'tinyasr')));
        if ($env === 'vajlabs') {
            $mode = strtolower(trim((string) config('legal.stt.vajlabs_mode', 'sync')));

            return $mode === 'async' ? 'vajlabs-async' : 'vajlabs-sync';
        }

        return 'tinyasr';
    }

    public function setActiveProvider(string $provider): bool
    {
        if (! isset(self::PROVIDERS[$provider])) {
            return false;
        }
        AppSetting::put('stt_provider', $provider);

        return true;
    }

    /** @return array<int, array{key:string,label:string,url:?string,configured:bool,active:bool,price_per_minute:int}> */
    public function providers(): array
    {
        $active = $this->activeProvider();
        $tinyUrl = (string) config('legal.stt.tinyasr_url', 'http://127.0.0.1:9093/transcribe');
        $vajKey = (string) config('legal.stt.vajlabs_key', '');
        $vajUrl = (string) config('legal.stt.vajlabs_base_url', 'https://api.vajlabs.ir/v1');

        $rows = [];
        foreach (self::PROVIDERS as $key => $info) {
            $rows[] = [
                'key' => $key,
                'label' => $info['label'],
                'url' => $key === 'tinyasr' ? $tinyUrl : $vajUrl,
                'configured' => $key === 'tinyasr' ? $tinyUrl !== '' : $vajKey !== '',
                'active' => $key === $active,
                'price_per_minute' => $info['price_per_minute'],
            ];
        }

        return $rows;
    }

    /** TTS runs in the voice gateway (TTS_URL); shown read-only here. */
    public function ttsStatus(): array
    {
        return [
            'label' => 'TTS درگاه صوتی ایزابل (TTS_URL)',
            'configured' => (bool) env('TTS_URL'),
        ];
    }

    /** @return array{ok:bool,message:string,latency_ms:int} */
    public function testConnection(string $provider): array
    {
        if (! isset(self::PROVIDERS[$provider])) {
            return ['ok' => false, 'message' => 'ارائه‌دهنده ناشناخته', 'latency_ms' => 0];
        }

        if ($provider !== 'tinyasr' && (string) config('legal.stt.vajlabs_key', '') === '') {
            return ['ok' => false, 'message' => 'کلید واج‌لبز در .env تنظیم نشده؛ تست زنده انجام نشد', 'latency_ms' => 0];
        }

        $start = microtime(true);
        try {
            if ($provider === 'tinyasr') {
                $url = (string) config('legal.stt.tinyasr_url', 'http://127.0.0.1:9093/transcribe');
                $health = preg_replace('~/transcribe/?$~', '/health', $url);
                $response = Http::timeout(10)->connectTimeout(4)->acceptJson()->get($health);
            } else {
                // Light authenticated probe; never sends audio or the key
                // anywhere except the provider itself.
                $base = rtrim((string) config('legal.stt.vajlabs_base_url', 'https://api.vajlabs.ir/v1'), '/');
                $response = Http::withToken((string) config('legal.stt.vajlabs_key'))
                    ->timeout(10)->connectTimeout(4)->acceptJson()
                    ->get($base.'/transcriptions');
            }
            $latency = (int) round((microtime(true) - $start) * 1000);

            return $response->successful()
                ? ['ok' => true, 'message' => 'اتصال موفق', 'latency_ms' => $latency]
                : ['ok' => false, 'message' => 'پاسخ خطا از ارائه‌دهنده ('.$response->status().')', 'latency_ms' => $latency];
        } catch (Throwable) {
            return ['ok' => false, 'message' => 'اتصال برقرار نشد', 'latency_ms' => (int) round((microtime(true) - $start) * 1000)];
        }
    }

    /** Voice usage grouped by provider for the panel (last $days days). */
    public function usageByProvider(int $days = 30): array
    {
        return DB::table('usage_events')
            ->where('channel', 'voice')
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('provider, model, count(*) as calls, sum(cost) as cost')
            ->groupBy('provider', 'model')
            ->orderByDesc('calls')
            ->get()
            ->map(function ($row) {
                $row = (array) $row;
                $row['minutes'] = 0.0;

                return $row;
            })
            ->all();
    }
}
