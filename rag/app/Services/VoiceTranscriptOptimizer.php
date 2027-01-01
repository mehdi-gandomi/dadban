<?php

namespace App\Services;

use App\Models\Consultation;
use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Conservative, deterministic voice-transcript optimization.
 *
 * Two halves, both meaning-preserving by design:
 *  1. A per-bot glossary + recent-conversation context string that is only
 *     handed to providers with a documented context parameter (VajLabs
 *     async `context`). TinyASR and VajLabs sync get no invented params.
 *  2. Post-correction that never rewrites freely: Persian spacing and
 *     punctuation, digit/phone/order-code normalization only in explicit
 *     contexts, and glossary-term spelling fixes with tight thresholds.
 *     Ordinary sentences, names, negation and amounts pass through intact.
 */
class VoiceTranscriptOptimizer
{
    private const MAX_TERMS = 120;

    private const MAX_TERM_LENGTH = 80;

    private const MAX_CONTEXT_LENGTH = 1500;

    /** Words that must never be "corrected" into a glossary term. */
    private const PROTECTED_WORDS = [
        'نه', 'نمی', 'نمی‌شود', 'نمی‌شود.', 'نیست', 'ندارم', 'ندارد', 'نمی‌خواهم', 'نمی‌خوام',
        'می‌شود', 'می‌خواهم', 'می‌خوام', 'دارم', 'دارد', 'است', 'هست', 'بود', 'شد',
        'من', 'تو', 'او', 'ما', 'شما', 'این', 'آن', 'که', 'را', 'به', 'از', 'در', 'با', 'برای',
        'قیمت', 'چند', 'چقدر', 'تومان', 'هزار', 'میلیون', 'میلیارد', 'روز', 'ماه', 'سال',
    ];

    /**
     * Glossary terms for one bot only, from data the bot already owns:
     * bot/business name, catalog names and codes, article/tutorial titles,
     * knowledge source titles and Q&A categories/tags. Other bots' and
     * tenants' data is never read.
     *
     * @return list<string>
     */
    /**
     * Manual per-bot glossary entries from the panel, one per line:
     *   WooCommerce | ووکامرس، وو کامرس
     *   اس‌ک‌یو | SKU
     *   ماسوره
     * The form before | is the preferred spelling; forms after it are
     * spoken/phonetic variants that may be mapped to it.
     *
     * @return list<array{term: string, variants: list<string>}>
     */
    public function parseManualGlossary(?string $text): array
    {
        $entries = [];
        foreach (preg_split('/\R/u', (string) $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            [$term, $variants] = array_pad(explode('|', $line, 2), 2, '');
            $term = trim((string) preg_replace('/\s+/u', ' ', $term));
            if ($term === '' || mb_strlen($term) > self::MAX_TERM_LENGTH) {
                continue;
            }
            $variantList = [];
            foreach (preg_split('/[,،]+/u', $variants) ?: [] as $variant) {
                $variant = trim((string) preg_replace('/\s+/u', ' ', $variant));
                if ($variant !== '' && mb_strlen($variant) <= self::MAX_TERM_LENGTH) {
                    $variantList[] = $variant;
                }
            }
            $entries[] = ['term' => $term, 'variants' => array_values(array_unique($variantList))];
            if (count($entries) >= self::MAX_TERMS) {
                break;
            }
        }

        return $entries;
    }

    /**
     * Manual entries first, then automatic terms as plain entries.
     *
     * @return list<array{term: string, variants: list<string>}>
     */
    public function glossaryEntriesForBot(LegalSetting $bot): array
    {
        $manual = Schema::hasColumn('legal_settings', 'voice_glossary')
            ? $this->parseManualGlossary($bot->voice_glossary ?? null)
            : [];
        $seen = [];
        foreach ($manual as $entry) {
            $seen[$this->normalizeKey($entry['term'])] = true;
        }
        $entries = $manual;
        foreach ($this->automaticGlossaryForBot($bot) as $term) {
            if (! isset($seen[$this->normalizeKey($term)])) {
                $entries[] = ['term' => $term, 'variants' => []];
            }
        }

        return array_slice($entries, 0, self::MAX_TERMS);
    }

    public function glossaryForBot(LegalSetting $bot): array
    {
        $flat = [];
        foreach ($this->glossaryEntriesForBot($bot) as $entry) {
            $flat[] = $entry['term'];
            foreach ($entry['variants'] as $variant) {
                $flat[] = $variant;
            }
        }

        return array_values(array_unique($flat));
    }

    /** @return list<string> */
    private function automaticGlossaryForBot(LegalSetting $bot): array
    {
        $terms = [];
        $add = function (?string $term) use (&$terms): void {
            $term = trim((string) preg_replace('/\s+/u', ' ', (string) $term));
            if ($term === '' || mb_strlen($term) < 2 || mb_strlen($term) > self::MAX_TERM_LENGTH) {
                return;
            }
            $terms[$this->normalizeKey($term)] ??= $term;
        };
        $addList = function (?string $value) use ($add): void {
            foreach (preg_split('/[,،\n|]+/u', (string) $value) ?: [] as $part) {
                $add($part);
            }
        };

        $add($bot->name ?? null);
        $add($bot->business_name ?? null);

        try {
            // Catalog: dadban uses catalog_products, sweingmachine catalog_items.
            foreach (['catalog_products', 'catalog_items'] as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $columns = array_values(array_filter(
                    ['name', 'code', 'sku', 'category', 'compatible_models', 'tags'],
                    fn (string $column): bool => Schema::hasColumn($table, $column),
                ));
                if ($columns === [] || ! Schema::hasColumn($table, 'bot_id')) {
                    continue;
                }
                $query = DB::table($table)->where('bot_id', $bot->id);
                if (Schema::hasColumn($table, 'active')) {
                    $query->where('active', true);
                }
                foreach ($query->limit(80)->get($columns) as $row) {
                    foreach ($columns as $column) {
                        in_array($column, ['name', 'code', 'sku'], true)
                            ? $add($row->{$column} ?? null)
                            : $addList($row->{$column} ?? null);
                    }
                }
            }

            $sources = [
                'knowledge_articles' => ['title', 'category', 'tags'],
                'knowledge_tutorials' => ['title', 'model_name', 'category', 'tags'],
                'legal_sources' => ['title'],
                'knowledge_qas' => ['category', 'tags'],
            ];
            foreach ($sources as $table => $wanted) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'bot_id')) {
                    continue;
                }
                $columns = array_values(array_filter(
                    $wanted,
                    fn (string $column): bool => Schema::hasColumn($table, $column),
                ));
                if ($columns === []) {
                    continue;
                }
                $query = DB::table($table)->where('bot_id', $bot->id);
                if (Schema::hasColumn($table, 'active')) {
                    $query->where('active', true);
                }
                foreach ($query->limit(60)->get($columns) as $row) {
                    foreach ($columns as $column) {
                        $column === 'title' || $column === 'model_name'
                            ? $add($row->{$column} ?? null)
                            : $addList($row->{$column} ?? null);
                    }
                }
            }
        } catch (\Throwable) {
            // Glossary is an optimization; a missing table on an old install
            // must never break transcription.
        }

        return array_slice(array_values($terms), 0, self::MAX_TERMS);
    }

    /**
     * Recent messages of this exact conversation (same bot + same visitor
     * owner), oldest first. Returns [] when the chat is unknown or foreign.
     *
     * @return list<string>
     */
    public function recentContext(LegalSetting $bot, ?string $owner, ?string $chatId, int $limit = 6): array
    {
        if (! $owner || ! $chatId) {
            return [];
        }
        try {
            $chat = Consultation::where('id', $chatId)
                ->where('bot_id', $bot->id)
                ->where('owner', $owner)
                ->first();
            if (! $chat) {
                return [];
            }

            return $chat->messages()
                ->whereIn('role', ['user', 'bot', 'human'])
                ->reorder('id', 'desc')
                ->limit($limit)
                ->get(['role', 'body'])
                ->reverse()
                ->map(fn ($message): string => trim(mb_substr((string) $message->body, 0, 300)))
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Context string for providers with a documented context parameter.
     * Combines the operator-configured context (if any), this bot's
     * glossary and the recent conversation, capped in length.
     *
     * @param  list<string>  $glossary
     * @param  list<string>  $recent
     */
    public function providerContext(array $glossary, array $recent, string $configured = ''): string
    {
        $parts = [];
        if (trim($configured) !== '') {
            $parts[] = trim($configured);
        }
        if ($glossary !== []) {
            $parts[] = 'واژه‌های تخصصی این کسب‌وکار: '.implode('، ', $glossary);
        }
        if ($recent !== []) {
            $parts[] = 'بافت گفت‌وگوی اخیر: '.implode(' | ', $recent);
        }

        return mb_substr(implode("\n", $parts), 0, self::MAX_CONTEXT_LENGTH);
    }

    /**
     * Deterministic, meaning-preserving correction of a raw transcript.
     *
     * @param  list<string|array{term: string, variants?: list<string>}>  $glossary
     */
    public function correct(string $raw, array $glossary = []): string
    {
        $text = trim($raw);
        if ($text === '') {
            return '';
        }

        // Arabic letter variants -> Persian spelling.
        $text = strtr($text, ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ؤ' => 'و', 'إ' => 'ا', 'أ' => 'ا']);
        // Arabic-Indic digits -> Persian digits (same value).
        $text = strtr($text, [
            '٠' => '۰', '١' => '۱', '٢' => '۲', '٣' => '۳', '٤' => '۴',
            '٥' => '۵', '٦' => '۶', '٧' => '۷', '٨' => '۸', '٩' => '۹',
        ]);

        $text = $this->normalizeExplicitNumbers($text);
        $text = $this->correctGlossaryTerms($text, $glossary);

        // Spacing: ZWNJ compounds and punctuation, without touching words.
        $text = (string) preg_replace('/\b(ن?می)\s+(?=[\p{L}])/u', '$1‌', $text);
        $text = (string) preg_replace('/\s+(ها|های|هایی|تر|ترین)(?=[\s،.؟!؛:…]|$)/u', '‌$1', $text);
        $text = (string) preg_replace('/\s+([،.؟!؛:…])/u', '$1', $text);
        $text = (string) preg_replace('/([،؛:…])(?=[\p{L}])/u', '$1 ', $text);
        $text = (string) preg_replace('/[ \t]+/u', ' ', $text);

        return trim($text);
    }

    /**
     * Phone / order-code normalization, only where the speaker explicitly
     * named the field. Amounts and ordinary numbers are left alone.
     */
    private function normalizeExplicitNumbers(string $text): string
    {
        // Digit groups after an explicit marker: «کد سفارش ۱۲۳ ۴۵۶» -> ۱۲۳۴۵۶,
        // «شماره موبایل ۰۹۱۲ ۳۴۵ ۶۷۸۹» -> one number. Latin digits become
        // Persian digits in these fields only.
        $text = (string) preg_replace_callback(
            '/(کد\s*(?:سفارش|پیگیری|رهگیری)?|شماره\s*(?:سفارش|پیگیری|رهگیری|موبایل|تلفن|تماس)?|تلفن|موبایل)(\s+(?:من|این))?\s*[:：]?\s*([0-9۰-۹][0-9۰-۹\s\-]{2,}[0-9۰-۹])/u',
            function (array $match): string {
                $digits = strtr($match[3], ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
                $digits = (string) preg_replace('/[\s\-]+/u', '', $digits);

                return $match[1].($match[2] ?? '').' '.$digits;
            },
            $text,
        );

        // Spoken numbers after an explicit marker, fully parsed or untouched:
        // «کد سفارش هزار و دویست و سی و چهار» -> «کد سفارش ۱۲۳۴».
        // Longest alternatives first so دویست is not read as دو + یست.
        $numberWords = 'میلیون|هشتصد|نهصد|هفتصد|ششصد|پانصد|چهارصد|سیصد|دویست|یکصد|پانزده|شانزده|هفده|هجده|نوزده|چهارده|سیزده|دوازده|یازده|پنجاه|هفتاد|هشتاد|شصت|چهل|بیست|هزار|چهار|پنج|شش|هفت|هشت|نه|ده|نود|صد|یک|دو|سه|سی|صفر';
        $text = (string) preg_replace_callback(
            '/(کد\s*(?:سفارش|پیگیری|رهگیری)?|شماره\s*(?:سفارش|پیگیری|رهگیری|موبایل|تلفن|تماس)?|تلفن|موبایل)(\s+(?:من|این))?\s*[:：]?\s*((?:'.$numberWords.')(?:\s+و\s+(?:'.$numberWords.'))*)/u',
            function (array $match): string {
                $value = $this->parseSpokenNumber($match[3]);

                return $value === null ? $match[0] : $match[1].($match[2] ?? '').' '.$this->toPersianDigits((string) $value);
            },
            $text,
        );

        return $text;
    }

    /**
     * Parse a Persian spoken number («هزار و دویست و سی و چهار» -> 1234,
     * digit-by-digit «صفر نه یک دو» -> 912 as an integer sequence is NOT
     * attempted: leading-zero sequences return null so phone numbers are
     * never mangled). Returns null when the phrase is not a clean number.
     */
    private function parseSpokenNumber(string $phrase): ?int
    {
        $units = ['صفر' => 0, 'یک' => 1, 'دو' => 2, 'سه' => 3, 'چهار' => 4, 'پنج' => 5, 'شش' => 6, 'هفت' => 7, 'هشت' => 8, 'نه' => 9];
        $teens = ['ده' => 10, 'یازده' => 11, 'دوازده' => 12, 'سیزده' => 13, 'چهارده' => 14, 'پانزده' => 15, 'شانزده' => 16, 'هفده' => 17, 'هجده' => 18, 'نوزده' => 19];
        $tens = ['بیست' => 20, 'سی' => 30, 'چهل' => 40, 'پنجاه' => 50, 'شصت' => 60, 'هفتاد' => 70, 'هشتاد' => 80, 'نود' => 90];
        $hundreds = ['صد' => 100, 'یکصد' => 100, 'دویست' => 200, 'سیصد' => 300, 'چهارصد' => 400, 'پانصد' => 500, 'ششصد' => 600, 'هفتصد' => 700, 'هشتصد' => 800, 'نهصد' => 900];

        $words = array_values(array_filter(preg_split('/\s+و\s+/u', trim($phrase)) ?: []));
        if ($words === [] || $words[0] === 'صفر') {
            return null;
        }

        $total = 0;
        $current = 0;
        foreach ($words as $word) {
            if (isset($units[$word]) || isset($teens[$word]) || isset($tens[$word]) || isset($hundreds[$word])) {
                $current += $units[$word] ?? $teens[$word] ?? $tens[$word] ?? $hundreds[$word];
            } elseif ($word === 'هزار') {
                $total += max(1, $current) * 1000;
                $current = 0;
            } elseif ($word === 'میلیون') {
                $total += max(1, $current) * 1000000;
                $current = 0;
            } else {
                return null;
            }
        }

        return $total + $current;
    }

    private function toPersianDigits(string $digits): string
    {
        return strtr($digits, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /**
     * Fix spelling of glossary terms only: exact normalized variants become
     * the canonical glossary spelling, and a unique near-miss (tight edit
     * distance, long enough token, not a protected/common word) is replaced.
     * Ambiguous or distant matches are left exactly as spoken.
     *
     * @param  list<string|array{term: string, variants?: list<string>}>  $glossary
     */
    private function correctGlossaryTerms(string $text, array $glossary): string
    {
        if ($glossary === []) {
            return $text;
        }

        // Index every spoken form (preferred + variants) by word count for
        // n-gram matching (1..3 words); a match yields the preferred form.
        $byWords = [];
        foreach ($glossary as $entry) {
            $preferred = is_array($entry) ? (string) ($entry['term'] ?? '') : (string) $entry;
            $forms = is_array($entry) ? array_merge([$preferred], $entry['variants'] ?? []) : [$preferred];
            foreach ($forms as $form) {
                $words = preg_split('/[\s‌]+/u', trim((string) $form)) ?: [];
                if (count($words) < 1 || count($words) > 3 || $preferred === '') {
                    continue;
                }
                // Recognizers merge/split words (چرخیاتی for چرخ خیاطی, ما سرهی
                // for ماسوره, اسکی و for اس کی یو), so index the spaceless key
                // under every span; exact/near thresholds still guard it.
                foreach ([1, 2, 3] as $span) {
                    $byWords[$span][] = ['term' => $preferred, 'key' => $this->normalizeKey((string) $form)];
                }
            }
        }
        if ($byWords === []) {
            return $text;
        }

        // Tokenize keeping separators so untouched text stays byte-identical.
        $tokens = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $wordIndexes = [];
        foreach ($tokens as $index => $token) {
            if (trim($token) !== '') {
                $wordIndexes[] = $index;
            }
        }

        $replacements = []; // word position => [span, replacement]
        $position = 0;
        while ($position < count($wordIndexes)) {
            $matched = false;
            foreach ([3, 2, 1] as $span) {
                if (! isset($byWords[$span]) || $position + $span > count($wordIndexes)) {
                    continue;
                }
                $candidateWords = [];
                for ($i = 0; $i < $span; $i++) {
                    $candidateWords[] = $this->stripPunctuation($tokens[$wordIndexes[$position + $i]]);
                }
                if (in_array('', $candidateWords, true)) {
                    continue;
                }
                $candidateKey = $this->normalizeKey(implode(' ', $candidateWords));
                $replacement = $this->matchGlossary($candidateKey, $candidateWords, $byWords[$span]);
                if ($replacement !== null) {
                    $replacements[$position] = [$span, $replacement];
                    $position += $span;
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                $position++;
            }
        }

        if ($replacements === []) {
            return $text;
        }

        $output = '';
        $position = 0;
        $tokenIndex = 0;
        while ($tokenIndex < count($tokens)) {
            if (trim($tokens[$tokenIndex]) === '') {
                $output .= $tokens[$tokenIndex];
                $tokenIndex++;
                continue;
            }
            if (isset($replacements[$position])) {
                [$span, $replacement] = $replacements[$position];
                // Preserve trailing punctuation of the last replaced word.
                $last = $tokens[$wordIndexes[$position + $span - 1]];
                $suffix = '';
                if (preg_match('/([،.؟!؛:…]+)$/u', $last, $m)) {
                    $suffix = $m[1];
                }
                $output .= $replacement.$suffix;
                $tokenIndex = $wordIndexes[$position + $span - 1] + 1;
                $position += $span;
                continue;
            }
            $output .= $tokens[$tokenIndex];
            $tokenIndex++;
            $position++;
        }

        return $output;
    }

    /**
     * @param  list<string>  $candidateWords
     * @param  list<array{term: string, key: string}>  $terms
     */
    private function matchGlossary(string $candidateKey, array $candidateWords, array $terms): ?string
    {
        // Exact normalized variant (ي/ك, ZWNJ vs space, phonetic form such
        // as «اسکی و» for اس‌ک‌یو) -> preferred spelling. This is operator
        // defined, so it applies even when a variant contains a common word.
        foreach ($terms as $term) {
            if ($term['key'] === $candidateKey) {
                return $term['term'];
            }
        }

        foreach ($candidateWords as $word) {
            if (in_array($word, self::PROTECTED_WORDS, true) || preg_match('/[0-9۰-۹]/u', $word)) {
                return null;
            }
        }

        // Near miss: only for long-enough candidates with one unique winner.
        $length = mb_strlen($candidateKey);
        if ($length < 5) {
            return null;
        }
        // A/B evidence (TinyASR + synthetic Persian): real mishearings of
        // long terms land at distance 2 (ماصورهی/ماسوره, چرخیاتی/چرخ‌خیاطی).
        // Distance 2 additionally requires the same first letter.
        $maxDistance = $length >= 6 ? 2 : 1;
        $best = null;
        $bestDistance = PHP_INT_MAX;
        $tied = false;
        foreach ($terms as $term) {
            if (abs(mb_strlen($term['key']) - $length) > $maxDistance) {
                continue;
            }
            $distance = $this->editDistance($candidateKey, $term['key']);
            if ($distance === 2 && mb_substr($candidateKey, 0, 1) !== mb_substr($term['key'], 0, 1)) {
                continue;
            }
            // Never swallow a following common word: «ژانومه رو» must stay
            // ژانومه + رو, not collapse into the glossary term alone.
            if (count($candidateWords) > 1
                && in_array(end($candidateWords), ['رو', 'را', 'و', 'هم', 'است', 'بود', 'شد', 'ها'], true)) {
                continue;
            }
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $term['term'];
                $tied = false;
            } elseif ($distance === $bestDistance) {
                $tied = true;
            }
        }

        return ! $tied && $best !== null && $bestDistance <= $maxDistance ? $best : null;
    }

    private function stripPunctuation(string $word): string
    {
        // Multibyte-safe: trim() with a UTF-8 charlist would eat raw bytes.
        return (string) preg_replace('/^[\s،.؟!؛:…«»()\[\]{}"\']+|[\s،.؟!؛:…«»()\[\]{}"\']+$/u', '', $word);
    }

    private function normalizeKey(string $term): string
    {
        $key = strtr(mb_strtolower(trim($term)), ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه']);

        return (string) preg_replace('/[\s‌]+/u', '', $key);
    }

    /** Multibyte Levenshtein distance. */
    private function editDistance(string $a, string $b): int
    {
        $aChars = mb_str_split($a);
        $bChars = mb_str_split($b);
        $previous = range(0, count($bChars));
        foreach ($aChars as $i => $aChar) {
            $current = [$i + 1];
            foreach ($bChars as $j => $bChar) {
                $current[] = min(
                    $previous[$j + 1] + 1,
                    $current[$j] + 1,
                    $previous[$j] + ($aChar === $bChar ? 0 : 1),
                );
            }
            $previous = $current;
        }

        return $previous[count($bChars)];
    }
}
