<?php
namespace App\Services;
use App\Models\ErrorLog;
use Illuminate\Support\Facades\Schema;
use Throwable;
/** Panel-visible error log (pre-Sentry). Secrets are scrubbed before storage. */
class ErrorRecorder {
    public function record(string $area, Throwable|string $error, ?int $botId = null, ?string $consultationId = null, array $context = []): void {
        try {
            if (! Schema::hasTable('error_logs')) { return; }
            $detail = $error instanceof Throwable ? get_class($error).': '.$error->getMessage().' @ '.$error->getFile().':'.$error->getLine() : $error;
            ErrorLog::create([
                'level' => 'error', 'area' => $area,
                'message' => ($context['message'] ?? null) ?: match ($area) {
                    'embedding' => __('ui.error_recorder.s1'), 'llm' => __('ui.error_recorder.s2'),
                    'mcp' => __('ui.error_recorder.s3'), 'queue' => __('ui.error_recorder.s4'),
                    'widget' => __('ui.error_recorder.s5'), default => __('ui.error_recorder.s6'),
                },
                'detail' => $this->scrub($detail), 'bot_id' => $botId,
                'consultation_id' => $consultationId,
                'context' => $context ? json_decode($this->scrub(json_encode($context, JSON_UNESCAPED_UNICODE)), true) : null,
            ]);
        } catch (Throwable) {
        }
    }
    private function scrub(string $text): string {
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9._-]+/i', __('ui.error_recorder.s7'), $text);
        $text = preg_replace('/\b(sk-[A-Za-z0-9_-]{8,}|[A-Za-z0-9_-]*api[_-]?key[A-Za-z0-9_-]*\s*[:=]\s*)\S+/i', __('ui.error_recorder.s8'), $text);
        return mb_substr($text, 0, 4000);
    }
}
