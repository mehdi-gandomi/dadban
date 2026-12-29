<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\LegalSetting;

/**
 * Cheap-first image understanding for knowledge sources.
 *
 * Order: local OCR (free) always; a vision model only when the bot has
 * one selected. The vision call goes through the panel-defined service
 * (AvalAI/OpenAI-compatible image input, Ollama/OpenWebUI local models
 * included) and usage is recorded so cost is never a misleading zero.
 * Results are cached by file hash in app_settings so re-indexing the
 * same file does not pay twice.
 */
class MediaAnalyzer
{
    public function __construct(private ModelGateway $gateway) {}

    /** OCR with tesseract fas+eng when present; '' when unavailable. */
    public function ocr(string $path): string
    {
        $binary = $this->which('tesseract');
        if ($binary === null || ! is_file($path)) {
            return '';
        }
        $out = $this->run([$binary, $path, 'stdout', '-l', 'fas+eng'], 60);

        return trim((string) $out);
    }

    /**
     * @return array{description: string, parts: array<int, array{name: string, location: string, x: ?float, y: ?float, w: ?float, h: ?float}>, problems: string, steps: string, ocr: string, cached: bool, warning: ?string}
     */
    public function analyzeImage(LegalSetting $bot, string $path, string $mime, string $title, string $manual): array
    {
        $ocr = $this->ocr($path);
        $base = ['description' => '', 'parts' => [], 'problems' => '', 'steps' => '', 'ocr' => $ocr, 'cached' => false, 'warning' => null];
        $model = trim((string) $bot->vision_model);
        if ($model === '' || ! is_file($path)) {
            return $base; // free mode: OCR + manual title/tags/description
        }
        $hash = hash_file('sha256', $path);
        $cacheKey = 'vision_cache_'.$hash.'_'.substr(hash('sha256', $bot->vision_provider.'|'.$model), 0, 12);
        $cached = AppSetting::get($cacheKey);
        if ($cached) {
            $data = json_decode($cached, true);
            if (is_array($data)) {
                return array_merge($base, $data, ['ocr' => $ocr !== '' ? $ocr : ($data['ocr'] ?? ''), 'cached' => true]);
            }
        }
        try {
            $small = $this->downscale($path, $mime);
            $bytes = (string) file_get_contents($small['path']);
            $prompt = 'این تصویر منبع دانش یک کسب‌وکار است. فقط بر اساس خود تصویر و به فارسی، JSON خالص برگردان با کلیدهای: '
                .'description (توضیح دقیق تصویر)، parts (آرایه‌ای از {name, location, x, y, w, h} که x/y/w/h نسبت ۰ تا ۱ جای قطعه در تصویر است)، '
                .'problems (مشکل‌هایی که این تصویر برای حلشان کاربرد دارد)، steps (مرحله‌های کار با قطعه‌ها اگر از تصویر معلوم است)، ocr (متن خوانده‌شده از تصویر). '
                .'چیزی که در تصویر نیست حدس نزن. عنوان منبع: '.$title.($manual !== '' ? ' توضیح صاحب کسب‌وکار: '.$manual : '');
            $payload = [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => 'image_url', 'image_url' => ['url' => 'data:'.$small['mime'].';base64,'.base64_encode($bytes)]],
                ]]],
                'stream' => false,
            ];
            $provider = $bot->vision_provider ?: 'avalai';
            $response = $this->gateway->request($provider, '/chat/completions', $payload, false, $bot->visionService);
            $this->recordUsage($bot, $provider, $model, $response->json('usage') ?? []);
            $content = (string) $response->json('choices.0.message.content');
            $data = $this->parseVisionJson($content);
            AppSetting::put($cacheKey, json_encode($data, JSON_UNESCAPED_UNICODE));

            return array_merge($base, $data, ['ocr' => $ocr !== '' ? $ocr : ($data['ocr'] ?? '')]);
        } catch (\Throwable $e) {
            app(ErrorRecorder::class)->record('vision', $e, $bot->id);
            $base['warning'] = __('media.vision_failed');

            return $base;
        }
    }

    /** Parse model JSON (tolerates code fences); plain text becomes description. */
    public function parseVisionJson(string $content): array
    {
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($content)));
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        $data = ($start !== false && $end !== false && $end > $start)
            ? json_decode(substr($text, $start, $end - $start + 1), true) : null;
        if (! is_array($data)) {
            return ['description' => $text, 'parts' => [], 'problems' => '', 'steps' => '', 'ocr' => ''];
        }
        $parts = [];
        foreach ((array) ($data['parts'] ?? []) as $part) {
            if (! is_array($part) || trim((string) ($part['name'] ?? '')) === '') {
                continue;
            }
            $num = fn ($v) => is_numeric($v) ? max(0.0, min(1.0, (float) $v)) : null;
            $parts[] = [
                'name' => (string) $part['name'],
                'location' => (string) ($part['location'] ?? ''),
                'x' => $num($part['x'] ?? null), 'y' => $num($part['y'] ?? null),
                'w' => $num($part['w'] ?? null), 'h' => $num($part['h'] ?? null),
            ];
        }

        return [
            'description' => (string) ($data['description'] ?? ''),
            'parts' => $parts,
            'problems' => is_array($data['problems'] ?? null) ? implode('، ', $data['problems']) : (string) ($data['problems'] ?? ''),
            'steps' => is_array($data['steps'] ?? null) ? implode("\n", $data['steps']) : (string) ($data['steps'] ?? ''),
            'ocr' => (string) ($data['ocr'] ?? ''),
        ];
    }

    /** Downscale to max 1280px JPEG via GD when available (cost control). */
    private function downscale(string $path, string $mime): array
    {
        if (! function_exists('imagecreatefromstring')) {
            return ['path' => $path, 'mime' => $mime];
        }
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if ($image === false) {
            return ['path' => $path, 'mime' => $mime];
        }
        $w = imagesx($image);
        $h = imagesy($image);
        if (max($w, $h) > 1280) {
            $scale = 1280 / max($w, $h);
            $image = imagescale($image, (int) round($w * $scale), (int) round($h * $scale));
        }
        $tmp = tempnam(sys_get_temp_dir(), 'dadban-vision-').'.jpg';
        imagejpeg($image, $tmp, 82);

        return ['path' => $tmp, 'mime' => 'image/jpeg'];
    }

    private function recordUsage(LegalSetting $bot, string $provider, string $model, array $usage): void
    {
        $input = (int) ($usage['prompt_tokens'] ?? $usage['input_tokens'] ?? 0);
        $output = (int) ($usage['completion_tokens'] ?? $usage['output_tokens'] ?? 0);
        $preset = config('legal.media.vision_presets.'.$model);
        $cost = $preset ? ($input * $preset['in'] + $output * $preset['out']) / 1000000 : 0.0;
        try {
            app(UsageRecorder::class)->record($bot, 'vision', $provider, $model, $input, $output, 0,
                (float) $cost, ['calls' => 1, 'priced' => (bool) $preset]);
        } catch (\Throwable) {
        }
    }

    private function which(string $binary): ?string
    {
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $dir) {
            $candidate = $dir.DIRECTORY_SEPARATOR.$binary;
            if (is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function run(array $command, int $timeout): ?string
    {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            return null;
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $out = '';
        $deadline = time() + $timeout;
        while (true) {
            $out .= (string) stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            if (! proc_get_status($process)['running']) {
                $out .= (string) stream_get_contents($pipes[1]);
                break;
            }
            if (time() > $deadline) {
                proc_terminate($process, 9);
                break;
            }
            usleep(50000);
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return $out;
    }
}
