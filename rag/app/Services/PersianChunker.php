<?php

namespace App\Services;

/**
 * Article-aware chunking for Persian legal text.
 *
 * Fixed 800-char windows cut articles mid-sentence and mixed unrelated
 * articles in one chunk, which hurt retrieval (a detention chunk answered
 * an insanity question). This splitter cleans OCR artifacts first, keeps
 * each «ماده N» together when it fits, and only sub-splits long articles
 * on بند/تبصره/sentence boundaries with a small overlap.
 */
class PersianChunker
{
    public const MAX = 1000;

    /** @return array<int, string> */
    public static function chunks(string $body): array
    {
        $text = PersianText::clean($body);
        if ($text === '') {
            return [];
        }
        // Split before every article heading, keeping the heading with its body.
        $segments = preg_split('/(?=^ماده\s*[0-9۰-۹]+\s*[-ـ:.]?)/mu', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $chunks = [];
        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }
            if (mb_strlen($segment) <= self::MAX) {
                // Merge a tiny preamble/heading into the previous chunk
                // instead of embedding a near-empty fragment.
                if (mb_strlen($segment) < 120 && $chunks && ! preg_match('/^ماده\s*[0-9۰-۹]/u', $segment)) {
                    $chunks[array_key_last($chunks)] .= "\n".$segment;
                } else {
                    $chunks[] = $segment;
                }

                continue;
            }
            foreach (self::packSentences($segment) as $part) {
                $chunks[] = $part;
            }
        }

        return $chunks ?: [$text];
    }

    /** @return array<int, string> */
    private static function packSentences(string $segment): array
    {
        // Sentence units: keep بند/تبصره markers attached to their text.
        $units = preg_split('/(?<=[.؟!؛])\s+|(?=^(?:تبصره|بند)\s*[0-9۰-۹]*\s*[-ـ:.])/mu', $segment, -1, PREG_SPLIT_NO_EMPTY) ?: [$segment];
        $parts = [];
        $current = '';
        foreach ($units as $unit) {
            $unit = trim($unit);
            if ($unit === '') {
                continue;
            }
            // A single unit longer than MAX (no punctuation): hard-split
            // on word boundaries so no chunk is unbounded.
            while (mb_strlen($unit) > self::MAX) {
                $cut = mb_strrpos(mb_substr($unit, 0, self::MAX), ' ');
                $cut = $cut && $cut > self::MAX * 0.5 ? $cut : self::MAX;
                if ($current !== '') {
                    $parts[] = $current;
                    $current = '';
                }
                $parts[] = trim(mb_substr($unit, 0, $cut));
                $unit = trim(mb_substr($unit, $cut));
            }
            if ($current !== '' && mb_strlen($current) + mb_strlen($unit) + 1 > self::MAX) {
                $parts[] = $current;
                // Overlap: carry the last sentence so context is not lost
                // at the boundary.
                $tail = preg_split('/(?<=[.؟!؛])\s+/u', $current) ?: [];
                $last = trim((string) end($tail));
                $current = mb_strlen($last) <= 200 ? $last : '';
            }
            $current = trim($current === '' ? $unit : $current.' '.$unit);
        }
        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }
}
