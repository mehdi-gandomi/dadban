<?php

namespace App\Services;

use App\Models\LegalSetting;
use Throwable;

class LegalAnswer
{
    public function __construct(private LawSearch $search, private VectorSearch $vectors, private ModelGateway $gateway) {}

    /** Greeting/about questions must not trigger source retrieval or tools. */
    public function intent(string $q): ?string
    {
        $text = trim(preg_replace('/[^\p{L}\p{N} ]+/u', ' ', PersianText::normalize($q)));
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (in_array($text, ['سلام', 'سلام علیکم', 'درود', 'وقت بخیر', 'صبح بخیر', 'عصر بخیر', 'شب بخیر', 'خسته نباشید', 'سلام چطوری', 'سلام خوبی', 'چطوری', 'خوبی'], true)) {
            return 'greeting';
        }
        foreach (['چه کاری می کنی', 'چه کاری میکنی', 'چیکار می کنی', 'چیکار میکنی', 'چه کارهایی می کنی', 'تو کی هستی', 'شما کی هستید', 'خودت را معرفی کن', 'خودتو معرفی کن', 'معرفی کن', 'قابلیت های تو', 'چه کمکی می توانی', 'چه کمکی میتونی', 'برای چه کاری هستی'] as $phrase) {
            if (str_contains($text, $phrase)) {
                return 'about';
            }
        }

        return null;
    }

    public function answer(string $q, bool $external, LegalSetting $settings, ?callable $emit = null, string $user = 'visitor'): array
    {
        $emit ??= static function (string $delta) {};
        $intent = $this->intent($q);
        if ($intent === 'greeting') {
            $body = 'سلام! من ربات پاسخگوی '.$settings->name.' هستم. سؤالتان را بپرسید تا بر اساس منابع پاسخ بدهم.';
            foreach (preg_split('/(?<=\s)/u', $body) as $word) {
                $emit($word);
            }

            return ['body' => $body, 'refs' => []];
        }
        if ($intent === 'about') {
            return ['body' => 'من ربات پاسخگوی '.$settings->name.' هستم؛ بر اساس منابع و اسنادی که برایم ثبت شده به سؤال‌ها پاسخ می‌دهم و منبع هر پاسخ را نشان می‌دهم. اگر پاسخ را در منابع پیدا نکنم، حدس نمی‌زنم و می‌توانم شما را به پشتیبان انسانی وصل کنم. سؤالتان را بپرسید.', 'refs' => []];
        }
        if ($external && $settings->organization?->capExceeded()) {
            $external = false;
        }
        if ($external && in_array($settings->provider, ['openwebui', 'dify'], true)) {
            try {
                $body = $this->gateway->chat($settings, $q, [], $user, $emit);
                if (trim($body) !== '') {
                    return ['body' => $body, 'refs' => []];
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }

            return ['body' => 'خطایی رخ داد، دوباره تلاش کنید. تنظیمات اتصال را بررسی کنید یا از پشتیبان کمک بگیرید.', 'refs' => []];
        }
        $refs = $this->search->local($q, $settings->id);
        $warning = '';
        if ($external && $settings->embedding_model) {
            try {
                $semantic = $this->vectors->find($settings, $q);
                $refs = collect([$refs[0] ?? null, ...$semantic, ...array_slice($refs, 1)])->filter()->unique('text')->take(4)->values()->all();
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('embedding', $e, $settings->id);
                $warning = 'به ارائه‌دهندهٔ embedding ('.$settings->embedding_provider.' / '.$settings->embedding_model.') وصل نشدم؛ نتایج متنی نمایش داده می‌شوند.\n';
            }
        }
        if ($external && $settings->dadras) {
            try {
                $refs = array_slice(array_merge($refs, $this->search->dadras($q)), 0, 6);
                try {
                    app(UsageRecorder::class)->record($settings, 'mcp', 'dadras', 'search_iranian_law');
                } catch (\Throwable) {
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('mcp', $e, $settings->id);
                $warning = "ارتباط با دادرس برقرار نشد. فقط منابع داخلی بررسی شدند.\n";
            }
        }
        if (! $refs) {
            return ['body' => $warning.'منبع کافی پیدا نکردم. موضوع را دقیق‌تر بنویسید یا از پشتیبان کمک بگیرید.', 'refs' => []];
        }
        $p = config('legal.providers.'.$settings->provider);
        if ($external && $settings->model && $p && $p['url'] && ($p['key'] || $settings->provider === 'custom')) {
            try {
                $answer = $this->gateway->chat($settings, $q, $refs, $user, $emit);
                if (is_string($answer) && preg_match_all('/\[(\d+)\]/', $answer, $ids) && min($ids[1]) >= 1 && max($ids[1]) <= count($refs)) {
                    return ['body' => $warning.$answer, 'refs' => $refs];
                }
            } catch (Throwable $e) {
                app(ErrorRecorder::class)->record('llm', $e, $settings->id);
            }
            $warning .= "پاسخ مستند مدل دریافت نشد. متن بازیابی‌شده را ببینید.\n";
        }

        $body = $warning.'بر اساس منبع «'.$refs[0]['title'].'» [1]: '.$refs[0]['text'];
        foreach (preg_split('/(?<=\s)/u', $body) as $word) {
            $emit($word);
        }

        return ['body' => $body, 'refs' => $refs];
    }
}
