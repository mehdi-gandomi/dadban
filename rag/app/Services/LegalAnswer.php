<?php

namespace App\Services;

use App\Models\LegalSetting;
use Throwable;

class LegalAnswer
{
    public function __construct(private LawSearch $search, private VectorSearch $vectors, private ModelGateway $gateway) {}

    public function answer(string $q, bool $external, LegalSetting $settings, ?callable $emit = null, string $user = 'visitor'): array
    {
        $emit ??= static function (string $delta) {};
        if ($external && $settings->organization?->capExceeded()) {
            $external = false;
        }
        if ($external && in_array($settings->provider, ['openwebui', 'dify'], true)) {
            try {
                $body = $this->gateway->chat($settings, $q, [], $user, $emit);
                if (trim($body) !== '') {
                    return ['body' => $body, 'refs' => []];
                }
            } catch (Throwable) {
            }

            return ['body' => 'موتور بیرونی پاسخ نداد. تنظیمات اتصال را بررسی کنید یا از پشتیبان کمک بگیرید.', 'refs' => []];
        }
        $refs = $this->search->local($q, $settings->id);
        $warning = '';
        if ($external && $settings->embedding_model) {
            try {
                $semantic = $this->vectors->find($settings, $q);
                $refs = collect([$refs[0] ?? null, ...$semantic, ...array_slice($refs, 1)])->filter()->unique('text')->take(4)->values()->all();
            } catch (Throwable) {
                $warning = "جست‌وجوی معنایی در دسترس نیست. نتایج متنی نمایش داده می‌شوند.\n";
            }
        }
        if ($external && $settings->dadras) {
            try {
                $refs = array_slice(array_merge($refs, $this->search->dadras($q)), 0, 6);
            } catch (Throwable) {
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
            } catch (Throwable) {
            }
            $warning .= "پاسخ مستند مدل دریافت نشد. متن بازیابی‌شده را ببینید.\n";
        }

        return ['body' => $warning."نزدیک‌ترین نتیجهٔ جست‌وجو [1]\n".$refs[0]['title']."\n".$refs[0]['text'], 'refs' => $refs];
    }
}
