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

    /** Versioned knowledge-engine contract, mirrored by indexer/chunker.py. */
    public const CONTRACT = 'rag-contract-v2';

    public const PARENT_MAX = 3000;

    /** @return array<int, string> */
    public static function chunks(string $body): array
    {
        return array_column(self::parents($body), 'text');
    }

    /**
     * Parent-child pairs (contract rag-contract-v2): the child is what
     * gets embedded/searched, the parent (its article/section, capped)
     * is the context shown to the model and in citations. Old chunks
     * without a parent fall back to the chunk itself at read time.
     *
     * @return array<int, array{text: string, parent: string}>
     */
    public static function parents(string $body): array
    {
        $text = PersianText::clean($body);
        if ($text === '') {
            return [];
        }
        // Split before every article heading, keeping the heading with its body.
        $segments = preg_split('/(?=^ماده\s*[0-9۰-۹]+\s*[-ـ:.]?)/mu', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $pairs = [];
        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }
            $parent = mb_strlen($segment) <= self::PARENT_MAX
                ? $segment
                : mb_strimwidth($segment, 0, self::PARENT_MAX, '…');
            if (mb_strlen($segment) <= self::MAX) {
                // Merge a tiny preamble/heading into the previous chunk
                // instead of embedding a near-empty fragment.
                $last = array_key_last($pairs);
                if (mb_strlen($segment) < 120 && $pairs && ! preg_match('/^ماده\s*[0-9۰-۹]/u', $segment)) {
                    $pairs[$last]['text'] .= "\n".$segment;
                    $pairs[$last]['parent'] .= "\n".$segment;
                } else {
                    $pairs[] = ['text' => $segment, 'parent' => $parent];
                }

                continue;
            }
            foreach (self::packSentences($segment) as $part) {
                $pairs[] = ['text' => $part, 'parent' => $parent];
            }
        }

        return $pairs ?: [['text' => $text, 'parent' => $text]];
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
