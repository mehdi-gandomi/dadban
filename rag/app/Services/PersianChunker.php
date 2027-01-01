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
 *
 * Phase 3: every chunk also keeps its heading path (markdown headings
 * and ماده headings) and its exact char span in the cleaned original
 * text, so a citation can return to the span. Markdown tables stay
 * with their header; when a table must split, the header row is
 * repeated at the top of every following chunk.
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
     * @return array<int, array{text: string, parent: string, heading_path: ?string, char_start: ?int, char_end: ?int}>
     */
    public static function parents(string $body): array
    {
        $text = PersianText::clean($body);
        if ($text === '') {
            return [];
        }
        $pairs = [];
        $headings = [];
        foreach (self::blocks($text) as $block) {
            if ($block['table']) {
                foreach (self::tableChunks($block['text']) as $part) {
                    $pairs[] = [
                        'text' => $part,
                        'parent' => mb_strlen($block['text']) <= self::PARENT_MAX ? $block['text'] : mb_strimwidth($block['text'], 0, self::PARENT_MAX, '…'),
                        'heading_path' => self::headingPath($headings),
                        'char_start' => $block['offset'],
                        'char_end' => $block['offset'] + mb_strlen($block['text']),
                    ];
                }

                continue;
            }
            foreach (self::segments($block['text'], $block['offset']) as $segment) {
                $headings = self::trackHeadings($headings, $segment['text']);
                $parent = mb_strlen($segment['text']) <= self::PARENT_MAX
                    ? $segment['text']
                    : mb_strimwidth($segment['text'], 0, self::PARENT_MAX, '…');
                $path = self::headingPath($headings);
                if (mb_strlen($segment['text']) <= self::MAX) {
                    $last = array_key_last($pairs);
                    if (mb_strlen($segment['text']) < 120 && $pairs && ! preg_match('/^ماده\s*[0-9۰-۹]/u', $segment['text'])) {
                        $pairs[$last]['text'] .= "\n".$segment['text'];
                        $pairs[$last]['parent'] .= "\n".$segment['text'];
                        $pairs[$last]['char_end'] = $segment['offset'] + mb_strlen($segment['text']);
                    } else {
                        $pairs[] = ['text' => $segment['text'], 'parent' => $parent, 'heading_path' => $path,
                            'char_start' => $segment['offset'], 'char_end' => $segment['offset'] + mb_strlen($segment['text'])];
                    }

                    continue;
                }
                $searchFrom = 0;
                foreach (self::packSentences($segment['text']) as $part) {
                    $needle = mb_substr($part, 0, 60);
                    $found = mb_strpos($segment['text'], $needle, $searchFrom);
                    $start = $found === false ? $searchFrom : $found;
                    $searchFrom = $start + max(1, mb_strlen($needle));
                    $pairs[] = ['text' => $part, 'parent' => $parent, 'heading_path' => $path,
                        'char_start' => $segment['offset'] + $start,
                        'char_end' => min($segment['offset'] + mb_strlen($segment['text']), $segment['offset'] + $start + mb_strlen($part))];
                }
            }
        }

        return $pairs ?: [['text' => $text, 'parent' => $text, 'heading_path' => null, 'char_start' => 0, 'char_end' => mb_strlen($text)]];
    }

    /** Split into markdown-table blocks and plain blocks, with char offsets. */
    private static function blocks(string $text): array
    {
        $blocks = [];
        $lines = preg_split('/(?<=\n)/u', $text) ?: [];
        $offset = 0;
        $current = '';
        $currentOffset = 0;
        $currentTable = null;
        $flush = function () use (&$blocks, &$current, &$currentOffset, &$currentTable) {
            if (trim($current) !== '') {
                $blocks[] = ['text' => trim($current), 'offset' => $currentOffset + (mb_strlen($current) - mb_strlen(ltrim($current))), 'table' => (bool) $currentTable];
            }
            $current = '';
            $currentTable = null;
        };
        foreach ($lines as $line) {
            $isTable = (bool) preg_match('/^\s*\|.*\|\s*$/u', trim($line));
            if ($currentTable === null) {
                $currentTable = $isTable;
                $currentOffset = $offset;
            } elseif ($isTable !== $currentTable) {
                $flush();
                $currentTable = $isTable;
                $currentOffset = $offset;
            }
            $current .= $line;
            $offset += mb_strlen($line);
        }
        $flush();

        return $blocks ?: [['text' => $text, 'offset' => 0, 'table' => false]];
    }

    /** Table chunks: header (+separator) repeated in every chunk. */
    private static function tableChunks(string $table): array
    {
        $rows = array_values(array_filter(array_map('trim', preg_split('/\R/u', $table) ?: [])));
        if (count($rows) < 2 || mb_strlen($table) <= self::MAX) {
            return [$table];
        }
        $header = [$rows[0]];
        $bodyRows = array_slice($rows, 1);
        if (isset($rows[1]) && preg_match('/^\|[\s:\-|]+\|$/u', $rows[1])) {
            $header[] = $rows[1];
            $bodyRows = array_slice($rows, 2);
        }
        $prefix = implode("\n", $header);
        $chunks = [];
        $current = $prefix;
        foreach ($bodyRows as $row) {
            if ($current !== $prefix && mb_strlen($current) + mb_strlen($row) + 1 > self::MAX) {
                $chunks[] = $current;
                $current = $prefix;
            }
            $current .= "\n".$row;
        }
        if ($current !== $prefix) {
            $chunks[] = $current;
        }

        return $chunks ?: [$table];
    }

    /** Article segments with offsets inside their block. */
    private static function segments(string $text, int $baseOffset): array
    {
        $parts = preg_split('/(?=^ماده\s*[0-9۰-۹]+\s*[-ـ:.]?)/mu', $text, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_OFFSET_CAPTURE) ?: [[$text, 0]];
        $segments = [];
        foreach ($parts as [$part, $byteOffset]) {
            $trimmed = trim($part);
            if ($trimmed === '') {
                continue;
            }
            $leading = mb_strlen($part) - mb_strlen(ltrim($part));
            $segments[] = [
                'text' => $trimmed,
                'offset' => $baseOffset + mb_strlen(substr($text, 0, $byteOffset)) + $leading,
            ];
        }

        return $segments;
    }

    private static function trackHeadings(array $headings, string $segment): array
    {
        foreach (preg_split('/\R/u', $segment) ?: [] as $line) {
            $line = trim($line);
            if (preg_match('/^(#{1,6})\s+(.+)$/u', $line, $m)) {
                $level = strlen($m[1]);
                $headings = array_filter($headings, fn ($k) => $k < $level, ARRAY_FILTER_USE_KEY);
                $headings[$level] = trim($m[2]);
            } elseif (preg_match('/^(ماده\s*[0-9۰-۹]+)/u', $line, $m)) {
                $headings[7] = $m[1];
            }
        }
        ksort($headings);

        return $headings;
    }

    private static function headingPath(array $headings): ?string
    {
        $path = implode(' > ', array_values(array_filter($headings)));

        return $path !== '' ? $path : null;
    }

    /** @return array<int, string> */
    private static function packSentences(string $segment): array
    {
        $units = preg_split('/(?<=[.؟!؛])\s+|(?=^(?:تبصره|بند)\s*[0-9۰-۹]*\s*[-ـ:.])/mu', $segment, -1, PREG_SPLIT_NO_EMPTY) ?: [$segment];
        $parts = [];
        $current = '';
        foreach ($units as $unit) {
            $unit = trim($unit);
            if ($unit === '') {
                continue;
            }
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
