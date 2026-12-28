<?php

namespace App\Services;

class HandoffRules
{
    public function wantsOperator(string $text): bool
    {
        $text = PersianText::normalize($text);
        if (preg_match('/نمی\s*خوا|وصل نکن|نیازی ندار|لازم ندار|نمی\s*خوام/u', $text)) {
            return false;
        }

        return (bool) preg_match('/^(?:سلام\s*)?(?:لطفا\s*)?(?:پشتیبان|اپراتور|انسان|پشتیبانی)(?: انسانی)?(?: می\s*خوا(?:هم|م)| لطفا)?[.!؟، ]*$|(?:به |با )(?:آدم|انسان|پشتیبان|اپراتور|کارشناس)(?: انسانی)?.*(?:وصل|صحبت|ارتباط)|(?:اپراتور|پشتیبان انسانی).*می\s*خوا/u', $text);
    }

    /** Returns handoff reason or null. Low confidence and sensitive topics never guess. */
    public function reason(string $text, float $confidence, bool $hasSource): ?string
    {
        if ($this->wantsOperator($text)) {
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
