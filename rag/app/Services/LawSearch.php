<?php

namespace App\Services;

use App\Models\LegalSource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LawSearch
{
    private function normalize(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', PersianText::normalize($text)));
    }

    /** Keep identifiers exact across lexical retrieval, vector candidates and remote snippets. */
    public function matchesIdentifiers(string $query, string $passage): bool
    {
        $query = PersianText::normalize($query);
        $passage = PersianText::normalize($passage);
        foreach (['/ماده\s*([0-9]+)/u', '/نسخه\s*([0-9]+(?:[.٫][0-9]+)*)/u', '/\b([a-z]+[-_]\d+)\b/iu'] as $pattern) {
            if (! preg_match_all($pattern, $query, $requested)) {
                continue;
            }
            preg_match_all($pattern, $passage, $available);
            if (! array_intersect($requested[1], $available[1])) {
                return false;
            }
        }

        return true;
    }

    /** Rerank: exact phrase and numeric matches outrank plain token overlap. */
    public function rerank(array $hits, string $query): array
    {
        $phrase = $this->normalize($query);
        $stop = explode(' ', 'و یا از به را در با برای یک چیست چه چیه است قانون ماده درباره شرایط طبق می گوید بگو توضیح بده متن آیا هست که اگه اگر بشه شود میشه');
        $words = array_values(array_diff(array_unique(explode(' ', $phrase)), $stop, ['']));
        foreach ($hits as &$hit) {
            $text = $this->normalize($hit['title'].' '.$hit['text']);
            $tokens = array_unique(explode(' ', $text));
            $overlap = $words ? count(array_intersect($words, $tokens)) / count($words) : 0;
            $hit['score'] = ($hit['score'] ?? 0)
                + $overlap * 4
                + ($phrase !== '' && str_contains($text, $phrase) ? 5 : 0)
                + count(array_filter(explode(' ', $phrase), fn ($w) => is_numeric($w) && str_contains($text, $w))) * 3;
        }

        return collect($hits)->sortByDesc('score')->values()->all();
    }

    public function local(string $query, int $bot): array
    {
        $words = array_unique(array_diff(explode(' ', $this->normalize($query)), explode(' ', 'و یا از به را در با برای یک چیست چه چیه است قانون ماده درباره شرایط طبق می گوید بگو توضیح بده متن آیا هست که')));
        if (! $words) {
            return [];
        }
        $hits = [];
        foreach (LegalSource::where('bot_id', $bot)->where('active', true)->lazyById(25) as $s) {
            $best = 0;
            foreach (PersianChunker::chunks($s->body) as $part) {
                $tokens = explode(' ', $this->normalize($s->title.' '.$part));
                $score = count(array_intersect($words, $tokens));
                if ($score > $best && $this->matchesIdentifiers($query, $s->title.' '.$part) && $score >= ceil(count($words) * 0.6) && ! array_diff(array_filter($words, 'is_numeric'), $tokens)) {
                    $best = $score;
                    $hits[$s->id] = ['source_id' => $s->id, 'title' => $s->title, 'url' => $s->url, 'text' => mb_strimwidth(trim($part), 0, 2000, '…'), 'score' => $score, 'source' => __('ui.law_search.s1'), 'tutorial_id' => $s->tutorial_id, 'tutorial_step_id' => $s->tutorial_step_id, 'step_position' => $s->step_position, 'article_id' => $s->article_id, 'qa_id' => $s->qa_id];
                }
            }
        }

        return array_slice($this->rerank(array_values($hits), $query), 0, 4);
    }

    public function dadras(string $query): array
    {
        return Cache::remember('dadras:'.hash('sha256', $query), 300, function () use ($query) {
            $result = Http::withOptions(['verify' => config('legal.ca'), 'allow_redirects' => false])->timeout(12)->connectTimeout(5)->accept('application/json, text/event-stream')->post('https://mcp.dadrasai.com/mcp', [
                'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'search_iranian_law', 'arguments' => ['query' => $query, 'limit' => 4]],
            ])->throw()->json('result');
            if (! isset($result['content'][0]['text']) || ($result['isError'] ?? false)) {
                throw new RuntimeException;
            }
            $text = $result['content'][0]['text'];
            $refs = [];
            foreach (preg_split('/\n\s*\n(?=\d+\. )/u', $text) as $part) {
                if (preg_match(__('ui.law_search.s2'), trim($part), $m)) {
                    $refs[] = ['title' => trim($m[1]), 'text' => mb_substr(trim($m[2]), 0, 2200), 'url' => $m[3], 'source' => __('ui.law_search.s3')];
                }
            }
            if (! $refs && str_contains($text, 'https://')) {
                throw new RuntimeException;
            }

            return $refs;
        });
    }
}
