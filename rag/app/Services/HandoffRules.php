<?php
namespace App\Services;

class HandoffRules
{
    /** Returns handoff reason or null. Low confidence and sensitive topics never guess. */
    public function reason(string $text, float $confidence, bool $hasSource): ?string
    {
        if (preg_match('/اپراتور|پشتیبان انسانی|به انسان|آدم وصل/u', $text)) {
            return 'درخواست مشتری';
        }
        if (preg_match('/ناراضی|شکایت|عصبانی|کلاهبرداری/u', $text)) {
            return 'نارضایتی مشتری';
        }
        if (preg_match('/رمز|کارت بانکی|CVV|کد ملی/u', $text)) {
            return 'موضوع حساس';
        }
        if (! $hasSource || $confidence < 0.35) {
            return 'اطمینان پایین';
        }

        return null;
    }
}
