<?php

namespace App\Services;

use App\Models\ErrorLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Panel-visible error log (pre-Sentry). Secrets are scrubbed before storage. */
class ErrorRecorder
{
    public function record(string $area, Throwable|string $error, ?int $botId = null, ?string $consultationId = null, array $context = []): void
    {
        $detail = $error instanceof Throwable ? get_class($error).': '.$error->getMessage().' @ '.$error->getFile().':'.$error->getLine() : $error;
        $message = ($context['message'] ?? null) ?: match ($area) {
            'embedding' => __('ui.error_recorder.s1'), 'llm' => __('ui.error_recorder.s2'),
            'mcp' => __('ui.error_recorder.s3'), 'queue' => __('ui.error_recorder.s4'),
            'widget' => __('ui.error_recorder.s5'), default => __('ui.error_recorder.s6'),
        };
        unset($context['message']);
        if (app()->bound('request') && request()) {
            $context['path'] = mb_substr((string) request()->path(), 0, 255);
            $context['method'] = request()->method();
        }
        $row = [
            'level' => 'error', 'area' => mb_substr($area, 0, 100),
            'message' => $this->scrub((string) $message),
            'detail' => $this->scrub($detail), 'bot_id' => $botId,
            'consultation_id' => $consultationId !== null ? mb_substr($consultationId, 0, 255) : null,
            'context' => $context ? json_decode($this->scrub(json_encode($context, JSON_UNESCAPED_UNICODE) ?: '{}'), true) : null,
        ];
        try {
            Log::error('[dadban] '.$row['area'].': '.$row['message'].' | '.$row['detail']);
        } catch (Throwable) {
        }
        try {
            if (! Schema::hasTable('error_logs')) {
                throw new \RuntimeException('error_logs table missing');
            }
            DB::transaction(fn () => ErrorLog::create($row));

            return;
        } catch (Throwable $first) {
            try {
                DB::table('error_logs')->insert([
                    'level' => 'error', 'area' => $row['area'],
                    'message' => mb_substr($row['message'], 0, 240),
                    'detail' => $row['detail'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                return;
            } catch (Throwable) {
                try {
                    Log::error('[dadban-error-log] '.$row['area'].': '.$row['message'].' | '.$row['detail'].' | log insert failed: '.$first->getMessage());
                } catch (Throwable) {
                }
            }
        }
    }

    private function scrub(string $text): string
    {
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9._-]+/i', __('ui.error_recorder.s7'), $text);
        $text = preg_replace('/\b(sk-[A-Za-z0-9_-]{8,}|[A-Za-z0-9_-]*api[_-]?key[A-Za-z0-9_-]*\s*[:=]\s*)\S+/i', __('ui.error_recorder.s8'), $text);

        return mb_substr($text, 0, 50000);
    }
}
