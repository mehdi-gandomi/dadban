<?php
namespace App\Services;

class PersianText
{
    public static function normalize(string $text): string
    {
        $map = ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ؤ' => 'و', 'إ' => 'ا', 'أ' => 'ا', 'ٱ' => 'ا', "\u{0640}" => '', "\u{200c}" => ' '];
        $text = strtr($text, $map);
        $text = strtr($text, array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), mb_str_split('01234567890123456789')));
        $text = preg_replace('/[\x{064B}-\x{0652}]/u', '', $text);

        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($text)));
    }

    public static function tokens(string $text): array
    {
        return array_values(array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', self::normalize($text)))));
    }
}
