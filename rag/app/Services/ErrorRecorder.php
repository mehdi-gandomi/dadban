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
                'message' => match ($area) {
                    'embedding' => 'خطا در بردارسازی منبع', 'llm' => 'خطا در پاسخ مدل زبانی',
                    'mcp' => 'خطا در ابزار MCP', 'queue' => 'خطا در کار پس‌زمینه',
                    'widget' => 'خطا در ویجت چت', default => 'خطای سیستم',
                },
                'detail' => $this->scrub($detail), 'bot_id' => $botId,
                'consultation_id' => $consultationId,
                'context' => $context ? json_decode($this->scrub(json_encode($context, JSON_UNESCAPED_UNICODE)), true) : null,
            ]);
        } catch (Throwable) {
        }
    }
    private function scrub(string $text): string {
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9._-]+/i', '$1[حذف شد]', $text);
        $text = preg_replace('/\b(sk-[A-Za-z0-9_-]{8,}|[A-Za-z0-9_-]*api[_-]?key[A-Za-z0-9_-]*\s*[:=]\s*)\S+/i', '[حذف شد]', $text);
        return mb_substr($text, 0, 4000);
    }
}
