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
    public static function providersList(): array
    {
        return [
        'tinyasr' => ['label' => __('ui.voice_admin_service.s1'), 'price_per_minute' => 0],
        'vajlabs-sync' => ['label' => __('ui.voice_admin_service.s2'), 'price_per_minute' => 200],
        'vajlabs-async' => ['label' => __('ui.voice_admin_service.s3'), 'price_per_minute' => 833],
    ];
    }

    public function activeProvider(): string
    {
        $stored = AppSetting::get('stt_provider');
        if ($stored !== null && isset(self::providersList()[$stored])) {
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
        if (! isset(self::providersList()[$provider])) {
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
        foreach (self::providersList() as $key => $info) {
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
            'label' => __('ui.voice_admin_service.s4'),
            'configured' => (bool) env('TTS_URL'),
        ];
    }

    /** @return array{ok:bool,message:string,latency_ms:int} */
    public function testConnection(string $provider): array
    {
        if (! isset(self::providersList()[$provider])) {
            return ['ok' => false, 'message' => __('ui.voice_admin_service.s5'), 'latency_ms' => 0];
        }

        if ($provider !== 'tinyasr' && (string) config('legal.stt.vajlabs_key', '') === '') {
            return ['ok' => false, 'message' => __('ui.voice_admin_service.s6'), 'latency_ms' => 0];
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
                ? ['ok' => true, 'message' => __('ui.voice_admin_service.s7'), 'latency_ms' => $latency]
                : ['ok' => false, 'message' => __('ui.voice_admin_service.s8').$response->status().')', 'latency_ms' => $latency];
        } catch (Throwable) {
            return ['ok' => false, 'message' => __('ui.voice_admin_service.s9'), 'latency_ms' => (int) round((microtime(true) - $start) * 1000)];
        }
    }

    /** TinyASR runtime/model files the local service needs. */
    private function tinyAsrFiles(): array
    {
        $model = (string) config('legal.stt.tinyasr_model', 'en-fa');
        $modelFile = $model === 'shenava-rizeh'
            ? ['models/shenava-rizeh.tzf', 'https://huggingface.co/Reza2kn/Shenava-Rizeh-v1.6/resolve/main/shenava-rizeh-v1.6.tzf']
            : ["models/{$model}.tzf.gz", "https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/{$model}.tzf.gz"];

        return [
            ['tinyasr.wasm', 'https://raw.githubusercontent.com/dkaraush/tinyasr/main/web/tinyasr.wasm'],
            ['models/silero_vad.onnx.gz', 'https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/silero_vad.onnx.gz'],
            $modelFile,
        ];
    }

    /** @return array{downloaded:bool,ready:bool,size:int,updated_at:?string,missing:array<int,string>} */
    public function tinyAsrModelStatus(): array
    {
        $dir = rtrim((string) config('legal.stt.tinyasr_dir', '/voice/tinyasr'), '/');
        $size = 0;
        $updated = null;
        $missing = [];
        foreach ($this->tinyAsrFiles() as [$name]) {
            $path = $dir.'/'.$name;
            if (is_file($path) && filesize($path) > 0) {
                $size += (int) filesize($path);
                $updated = max($updated ?? 0, (int) filemtime($path));
            } else {
                $missing[] = $name;
            }
        }
        $health = $this->testConnection('tinyasr');

        return [
            'downloaded' => $missing === [],
            'ready' => $missing === [] && $health['ok'],
            'size' => $size,
            'updated_at' => $updated ? date('Y-m-d H:i', $updated) : null,
            'missing' => $missing,
        ];
    }

    /** Download missing TinyASR files (panel retry); existing files are kept. */
    public function downloadTinyAsrModel(): array
    {
        $dir = rtrim((string) config('legal.stt.tinyasr_dir', '/voice/tinyasr'), '/');
        try {
            foreach ($this->tinyAsrFiles() as [$name, $url]) {
                $path = $dir.'/'.$name;
                if (is_file($path) && filesize($path) > 0) {
                    continue;
                }
                if (! is_dir(dirname($path))) {
                    mkdir(dirname($path), 0775, true);
                }
                $response = Http::timeout(300)->connectTimeout(10)->get($url);
                if (! $response->successful() || $response->body() === '') {
                    return ['ok' => false, 'message' => __('ui.voice_management.model_download_failed', ['file' => $name, 'status' => $response->status()])];
                }
                $tmp = $path.'.tmp-'.getmypid();
                file_put_contents($tmp, $response->body());
                rename($tmp, $path);
            }
        } catch (Throwable $exception) {
            return ['ok' => false, 'message' => __('ui.voice_management.model_download_error', ['error' => $exception->getMessage()])];
        }

        return ['ok' => true, 'message' => __('ui.voice_management.model_downloaded')];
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
