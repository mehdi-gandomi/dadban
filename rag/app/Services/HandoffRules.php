<?php
namespace App\Services;

class HandoffRules
{
    /** Returns handoff reason or null. Low confidence and sensitive topics never guess. */
    public function reason(string $text, float $confidence, bool $hasSource): ?string
    {
        if (preg_match('/اپراتور|پشتیبان انسانی|به انسان|آدم وصل/u', $text)) {
            return __('ui.handoff_rules.s1');
        }
        if (preg_match('/ناراضی|شکایت|عصبانی|کلاهبرداری/u', $text)) {
            return __('ui.handoff_rules.s2');
        }
        if (preg_match('/رمز|کارت بانکی|CVV|کد ملی/u', $text)) {
            return __('ui.handoff_rules.s3');
        }
        if (! $hasSource || $confidence < 0.35) {
            return __('ui.handoff_rules.s4');
        }

        return null;
    }
}
