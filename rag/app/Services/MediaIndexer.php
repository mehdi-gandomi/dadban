<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\LegalSource;
use RuntimeException;

/**
 * Turns an image/video source into searchable segments.
 * Image: one segment (manual + OCR + vision description/parts).
 * Video: scene-aware time windows; each window gets its transcript
 * slice (STT on that slice), a key frame, OCR + vision of the frame.
 * Original media and frames stay on disk and are linked from the
 * chunk metadata so the widget can show the visual guide.
 */
class MediaIndexer
{
    public function __construct(private MediaAnalyzer $analyzer, private SpeechToText $stt) {}

    public static function mediaDir(int $sourceId): string
    {
        return storage_path('app/knowledge-media/'.$sourceId);
    }

    public static function mediaUrl(int $sourceId, string $file): string
    {
        return '/knowledge-media/'.$sourceId.'/'.rawurlencode(basename($file));
    }

    /**
     * @return array<int, array{text: string, media: array}>
     */
    public function segments(LegalSource $source, LegalSetting $bot): array
    {
        return $source->source_type === 'video'
            ? $this->videoSegments($source, $bot)
            : $this->imageSegments($source, $bot);
    }

    private function imageSegments(LegalSource $source, LegalSetting $bot): array
    {
        $path = storage_path('app/'.$source->media_path);
        $this->stage($source, 'analyzing', 20);
        $manual = trim(($source->manual_description ?? '').' '.($source->manual_tags ?? ''));
        $analysis = $this->analyzer->analyzeImage($bot, $path, $source->media_mime ?: 'image/jpeg', $source->title, $manual);
        $text = $this->compose($source, $analysis, '');
        if (trim($text) === '') {
            throw new RuntimeException(__('media.no_media_text'));
        }
        $this->saveMeta($source, [
            'analysis' => $analysis,
            'calls_estimate' => $bot->vision_model ? 1 : 0,
            'cached' => $analysis['cached'] ?? false,
            'warning' => $analysis['warning'] ?? null,
        ]);

        return [[
            'text' => $text,
            'media' => [
                'type' => 'image',
                'image_url' => self::mediaUrl($source->id, basename((string) $source->media_path)),
                'parts' => $analysis['parts'],
                'title' => $source->title,
                'tutorial_id' => $source->tutorial_id,
                'tutorial_step_id' => $source->tutorial_step_id,
                'step_position' => $source->step_position,
            ],
        ]];
    }

    private function videoSegments(LegalSource $source, LegalSetting $bot): array
    {
        $path = storage_path('app/'.$source->media_path);
        $ffmpeg = $this->tool((string) config('legal.media.ffmpeg', 'ffmpeg'));
        if ($ffmpeg === null) {
            throw new RuntimeException(__('media.ffmpeg_missing'));
        }
        $duration = $this->duration($path);
        if ($duration > (int) config('legal.media.video_max_seconds', 1800)) {
            throw new RuntimeException(__('media.video_too_long'));
        }
        $source->media_duration = $duration;
        $range = $source->mediaMeta();
        if (isset($range['range_start']) || isset($range['range_end'])) {
            $start = max(0.0, (float) ($range['range_start'] ?? 0));
            $end = min($duration ?: (float) ($range['range_end'] ?? $start + 1), (float) ($range['range_end'] ?? $duration));
            $windows = [[$start, max($start + 1, $end)]];
        } else {
            $windows = self::segmentWindows($duration, $this->sceneTimes($ffmpeg, $path),
                (int) config('legal.media.segment_seconds', 20), (int) config('legal.media.max_frames', 30));
        }
        $this->saveMeta($source, ['calls_estimate' => $bot->vision_model ? count($windows) : 0, 'windows' => count($windows)]);

        $dir = self::mediaDir($source->id);
        @mkdir($dir, 0775, true);
        $this->stage($source, 'audio', 10);
        $audio = $dir.'/audio.wav';
        $hasAudio = $this->run([$ffmpeg, '-y', '-i', $path, '-vn', '-ac', '1', '-ar', '16000', '-c:a', 'pcm_s16le', $audio], 600) !== null
            && is_file($audio) && filesize($audio) > 1000;

        $segments = [];
        $warnings = [];
        $seenFrames = [];
        foreach ($windows as $i => [$start, $end]) {
            $percent = 15 + (int) round(65 * ($i + 1) / max(1, count($windows)));
            $transcript = '';
            if ($hasAudio) {
                $this->stage($source, 'transcribing', $percent);
                $slice = $dir.'/slice-'.$i.'.wav';
                $this->run([$ffmpeg, '-y', '-ss', (string) $start, '-t', (string) ($end - $start), '-i', $audio, '-c', 'copy', $slice], 120);
                if (is_file($slice)) {
                    try {
                        $transcript = $this->stt->transcribe((string) file_get_contents($slice), $bot)['text'];
                    } catch (\Throwable) {
                        $warnings[] = __('media.stt_failed_note');
                    }
                    @unlink($slice);
                }
            }
            $this->stage($source, 'framing', $percent);
            $frame = $dir.'/frame-'.$i.'.jpg';
            $mid = $start + ($end - $start) / 2;
            $this->run([$ffmpeg, '-y', '-ss', (string) $mid, '-i', $path, '-frames:v', '1', '-vf', 'scale=960:-2', '-q:v', '4', $frame], 120);
            $analysis = ['description' => '', 'parts' => [], 'problems' => '', 'steps' => '', 'ocr' => '', 'cached' => false, 'warning' => null];
            if (is_file($frame)) {
                // Skip vision for a near-identical frame (cost control):
                // same coarse hash as the previous frame reuses its text.
                $hash = substr((string) hash_file('sha256', $frame), 0, 8);
                $coarse = $this->coarseHash($frame);
                if (isset($seenFrames[$coarse])) {
                    $analysis = $seenFrames[$coarse];
                    $analysis['cached'] = true;
                } else {
                    $this->stage($source, 'vision', $percent);
                    $manual = trim(($source->manual_description ?? '').' '.($source->manual_tags ?? ''));
                    $analysis = $this->analyzer->analyzeImage($bot, $frame, 'image/jpeg', $source->title, $manual);
                    $seenFrames[$coarse] = $analysis;
                }
                unset($hash);
            }
            if (! empty($analysis['warning'])) {
                $warnings[] = $analysis['warning'];
            }
            $text = $this->compose($source, $analysis, $transcript);
            if (trim($text) === '') {
                continue;
            }
            $segments[] = [
                'text' => $text,
                'media' => [
                    'type' => 'video',
                    'video_url' => self::mediaUrl($source->id, basename((string) $source->media_path)),
                    'frame_url' => is_file($frame) ? self::mediaUrl($source->id, basename($frame)) : null,
                    'start' => round($start, 1),
                    'end' => round($end, 1),
                    'parts' => $analysis['parts'],
                    'title' => $source->title,
                    'tutorial_id' => $source->tutorial_id,
                    'tutorial_step_id' => $source->tutorial_step_id,
                    'step_position' => $source->step_position,
                ],
            ];
        }
        @unlink($audio);
        if (! $segments) {
            throw new RuntimeException(__('media.no_media_text'));
        }
        $meta = $source->mediaMeta();
        $meta['warning'] = $warnings ? implode(' ', array_unique($warnings)) : null;
        $meta['windows'] = count($windows);
        $this->saveMeta($source, $meta);

        return $segments;
    }

    private function compose(LegalSource $source, array $analysis, string $transcript): string
    {
        $parts = array_map(fn ($p) => $p['name'].($p['location'] ? ' ('.$p['location'].')' : ''), $analysis['parts'] ?? []);
        $lines = array_filter([
            $source->title,
            $source->manual_tags ? 'برچسب‌ها: '.$source->manual_tags : '',
            $source->manual_description ?: '',
            $transcript !== '' ? 'متن صحبت فیلم: '.$transcript : '',
            $analysis['description'] ?? '',
            $parts ? 'قطعه‌های تصویر: '.implode('، ', $parts) : '',
            ($analysis['problems'] ?? '') !== '' ? 'کاربرد برای مشکل: '.$analysis['problems'] : '',
            ($analysis['steps'] ?? '') !== '' ? 'مرحله‌ها: '.$analysis['steps'] : '',
            ($analysis['ocr'] ?? '') !== '' ? 'متن داخل تصویر: '.$analysis['ocr'] : '',
        ], fn ($line) => trim((string) $line) !== '');

        return implode("\n", $lines);
    }

    /**
     * Scene-aware windows: cut at scene changes, merge tiny scenes,
     * split long ones, cap the count (cost control).
     *
     * @param  array<int, float>  $sceneTimes
     * @return array<int, array{0: float, 1: float}>
     */
    public static function segmentWindows(float $duration, array $sceneTimes, int $segmentSeconds = 20, int $maxFrames = 30): array
    {
        if ($duration <= 0) {
            return [[0.0, max(1.0, (float) $segmentSeconds)]];
        }
        $cuts = [0.0];
        foreach ($sceneTimes as $time) {
            if ($time > 3 && $time < $duration - 2) {
                $cuts[] = (float) $time;
            }
        }
        $cuts[] = $duration;
        sort($cuts);
        $windows = [];
        for ($i = 0; $i < count($cuts) - 1; $i++) {
            $start = $cuts[$i];
            $end = $cuts[$i + 1];
            while ($end - $start > $segmentSeconds * 1.5) {
                $windows[] = [$start, $start + $segmentSeconds];
                $start += $segmentSeconds;
            }
            if ($end - $start >= 2) {
                $windows[] = [$start, $end];
            } elseif ($windows) {
                $windows[count($windows) - 1][1] = $end;
            } else {
                $windows[] = [$start, $end];
            }
        }
        if (count($windows) > $maxFrames) {
            $step = (int) ceil(count($windows) / $maxFrames);
            $merged = [];
            foreach (array_chunk($windows, $step) as $group) {
                $merged[] = [$group[0][0], $group[count($group) - 1][1]];
            }
            $windows = $merged;
        }

        return $windows;
    }

    /** @return array<int, float> */
    public static function parseSceneTimes(string $stderr): array
    {
        preg_match_all('/pts_time:([0-9.]+)/', $stderr, $matches);

        return array_map('floatval', $matches[1] ?? []);
    }

    private function sceneTimes(string $ffmpeg, string $path): array
    {
        $out = $this->run([$ffmpeg, '-i', $path, '-vf', "select='gt(scene,0.35)',showinfo", '-f', 'null', '-'], 300, true);

        return self::parseSceneTimes((string) $out);
    }

    private function duration(string $path): float
    {
        $ffprobe = $this->tool((string) config('legal.media.ffprobe', 'ffprobe'));
        if ($ffprobe !== null) {
            $out = $this->run([$ffprobe, '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', $path], 60);
            if (is_numeric(trim((string) $out))) {
                return (float) trim((string) $out);
            }
        }

        return 0.0;
    }

    /** Coarse perceptual hash (8x8 grayscale average) for duplicate frames. */
    private function coarseHash(string $path): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return substr((string) hash_file('sha256', $path), 0, 16);
        }
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if ($image === false) {
            return substr((string) hash_file('sha256', $path), 0, 16);
        }
        $small = imagescale($image, 8, 8);
        $values = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $values[] = (int) ((($rgb >> 16) & 255) * 0.3 + (($rgb >> 8) & 255) * 0.59 + ($rgb & 255) * 0.11);
            }
        }
        $avg = array_sum($values) / count($values);
        $bits = '';
        foreach ($values as $value) {
            $bits .= $value >= $avg ? '1' : '0';
        }

        return $bits;
    }

    private function stage(LegalSource $source, string $stage, int $percent): void
    {
        $meta = $source->mediaMeta();
        $meta['stage'] = $stage;
        $meta['stage_percent'] = max(0, min(99, $percent));
        $source->media_meta = json_encode($meta, JSON_UNESCAPED_UNICODE);
        LegalSource::whereKey($source->id)->update([
            'index_state' => $stage,
            'media_meta' => $source->media_meta,
            'media_duration' => $source->media_duration,
        ]);
    }

    private function saveMeta(LegalSource $source, array $meta): void
    {
        $merged = array_merge($source->mediaMeta(), $meta);
        $source->media_meta = json_encode($merged, JSON_UNESCAPED_UNICODE);
        LegalSource::whereKey($source->id)->update([
            'media_meta' => $source->media_meta,
            'media_duration' => $source->media_duration,
        ]);
    }

    public static function ffmpegAvailable(): bool
    {
        return self::findTool((string) config('legal.media.ffmpeg', 'ffmpeg')) !== null;
    }

    private function tool(string $name): ?string
    {
        return self::findTool($name);
    }

    private static function findTool(string $name): ?string
    {
        if (str_contains($name, '/') || str_contains($name, '\\')) {
            return is_executable($name) ? $name : null;
        }
        foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $dir) {
            $candidate = $dir.DIRECTORY_SEPARATOR.$name;
            if (is_executable($candidate)) {
                return $candidate;
            }
            if (is_executable($candidate.'.exe')) {
                return $candidate.'.exe';
            }
        }

        return null;
    }

    private function run(array $command, int $timeout, bool $stderr = false): ?string
    {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            return null;
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $out = '';
        $err = '';
        $deadline = time() + $timeout;
        while (true) {
            $out .= (string) stream_get_contents($pipes[1]);
            $err .= (string) stream_get_contents($pipes[2]);
            if (! proc_get_status($process)['running']) {
                $out .= (string) stream_get_contents($pipes[1]);
                $err .= (string) stream_get_contents($pipes[2]);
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

        return $stderr ? $err : $out;
    }
}
