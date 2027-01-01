<?php

namespace App\Services;

class PersianText
{
    /** Bump when normalize() changes; part of every cache key. */
    public const VERSION = 'fa-norm-v1';

    public static function normalize(string $text): string
    {
        $map = ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ؤ' => 'و', 'إ' => 'ا', 'أ' => 'ا', 'ٱ' => 'ا', "\u{0640}" => '', "\u{200c}" => ' '];
        $text = strtr($text, $map);
        $text = strtr($text, array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), mb_str_split('01234567890123456789')));
        $text = preg_replace('/[\x{064B}-\x{0652}]/u', '', $text);

        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($text)));
    }

    /**
     * Clean OCR/extraction artifacts while preserving the readable text
     * (unlike normalize(), which lowercases and strips punctuation for
     * matching). Joins spaced letters («م ا د ه» -> «ماده»), unifies
     * Arabic ي/ك/ة, drops tatweel/diacritics/bidi controls and fixes
     * common ZWNJ spacing.
     */
    public static function clean(string $text): string
    {
        $text = str_replace(["\u{200e}", "\u{200f}", "\u{202a}", "\u{202b}", "\u{202c}", "\u{feff}"], '', $text);
        $map = ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ؤ' => 'و', 'إ' => 'ا', 'أ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ی', "\u{0640}" => ''];
        $text = strtr($text, $map);
        $text = preg_replace('/[\x{064B}-\x{0652}]/u', '', $text);
        // Arabic-Indic digits -> Persian digits (keep Latin digits as-is).
        $text = strtr($text, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'), mb_str_split('۰۱۲۳۴۵۶۷۸۹')));
        // Join 3+ spaced single letters: OCR often emits «م ا د ه -239».
        $text = preg_replace_callback('/(?:(?<=^)|(?<=\s))(?:[\p{L}] ){2,}[\p{L}](?=\s|$|[-ـ:.])/mu',
            fn ($m) => str_replace(' ', '', $m[0]), $text);
        // «ماده -239» / «ماده ـ ۲۳۹» -> «ماده 239»
        $text = preg_replace('/ماده\s*[-ـ]\s*([0-9۰-۹]+)/u', 'ماده $1', $text);
        // ZWNJ for می/نمی prefixes and ها/های suffixes written with space.
        $text = preg_replace('/(?<=^|\s)(ن?می)\s+(?=[\p{L}])/mu', "$1\u{200c}", $text);
        $text = preg_replace('/([\p{L}])\s+(ها|های|هایی)(?=\s|$|[.،؛؟!])/mu', "$1\u{200c}$2", $text);
        // Punctuation spacing and blank-line cleanup.
        $text = preg_replace('/\s+([.،؛؟!:\x{00BB}])/u', '$1', $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }

    public static function tokens(string $text): array
    {
        return array_values(array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', self::normalize($text)))));
    }
}
