<?php

namespace App\Services;

use App\Models\LegalSetting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VectorSearch
{
    public function __construct(private ModelGateway $api) {}

    public function profile(LegalSetting $bot): string
    {
        return hash('sha256', $bot->embedding_provider.'|'.$bot->embedding_model.'|'.config('legal.providers.'.$bot->embedding_provider.'.url'));
    }

    public function embed(LegalSetting $bot, array $texts): array
    {
        $texts = array_values(array_map(fn ($t) => trim((string) $t) !== '' ? (string) $t : ' ', $texts));
        try {
            return $this->embedOnce($bot, $texts);
        } catch (RuntimeException $e) {
            // AvalAI/OpenAI-compatible providers return 400 when a batch or a
            // single input exceeds the model limit (some embedding models cap
            // input at 1024 tokens): split the batch, then the text itself.
            if (! str_contains($e->getMessage(), 'HTTP 400')) {
                throw $e;
            }
            if (count($texts) > 1) {
                $half = (int) ceil(count($texts) / 2);

                return array_merge($this->embed($bot, array_slice($texts, 0, $half)), $this->embed($bot, array_slice($texts, $half)));
            }
            $text = $texts[0];
            if (mb_strlen($text) > 200) {
                $mid = (int) (mb_strlen($text) / 2);
                $parts = $this->embed($bot, [mb_substr($text, 0, $mid), mb_substr($text, $mid)]);
                $avg = [];
                foreach ($parts[0] as $i => $v) {
                    $avg[$i] = ($v + $parts[1][$i]) / 2;
                }
                $norm = sqrt(array_sum(array_map(fn ($n) => $n * $n, $avg))) ?: 1;

                return [array_map(fn ($n) => $n / $norm, $avg)];
            }
            throw $e;
        }
    }

    /**
     * Embed several batches with bounded concurrency. Any pool failure
     * falls back to sequential embed() per batch (retry/backoff and
     * 400-splitting live there), so speed never costs correctness.
     *
     * @param  array<int, array<int, string>>  $batches
     * @return array<int, array<int, array<int, float>>>
     */
    public function embedBatches(LegalSetting $bot, array $batches): array
    {
        $batches = array_values(array_map(
            fn ($texts) => array_values(array_map(fn ($t) => trim((string) $t) !== '' ? (string) $t : ' ', $texts)),
            $batches
        ));
        if (count($batches) <= 1) {
            return array_map(fn ($texts) => $this->embed($bot, $texts), $batches);
        }
        try {
            $responses = $this->api->embeddingsPool(
                $bot->embedding_provider,
                array_map(fn ($texts) => ['model' => $bot->embedding_model, 'input' => $texts, 'encoding_format' => 'float'], $batches),
                $bot->embeddingService
            );
            $out = [];
            foreach ($batches as $i => $texts) {
                $out[$i] = $this->parseEmbeddings($bot, $texts, $responses[$i]);
            }

            return $out;
        } catch (\Throwable) {
            return array_map(fn ($texts) => $this->embed($bot, $texts), $batches);
        }
    }

    private function embedOnce(LegalSetting $bot, array $texts): array
    {
        $response = $this->api->request($bot->embedding_provider, '/embeddings', ['model' => $bot->embedding_model, 'input' => $texts, 'encoding_format' => 'float'], false, $bot->embeddingService);

        return $this->parseEmbeddings($bot, $texts, $response);
    }

    private function parseEmbeddings(LegalSetting $bot, array $texts, $response): array
    {
        $rows = $response->json('data');
        try {
            $tokens = (int) ($response->json('usage.total_tokens') ?? $response->json('usage.prompt_tokens') ?? 0);
            if (! $tokens) {
                $tokens = (int) ceil(array_sum(array_map(fn ($t) => mb_strlen($t), $texts)) / 4);
            }
            $price = config('legal.prices.'.$bot->embedding_provider, []);
            app(UsageRecorder::class)->record($bot, 'embedding', $bot->embedding_provider, $bot->embedding_model,
                0, 0, $tokens, $tokens * ($price['embedding'] ?? 0) / 1000, ['texts' => count($texts)]);
        } catch (\Throwable) {
        }
        if (! is_array($rows) || count($rows) !== count($texts)) {
            throw new RuntimeException('Invalid embeddings');
        }
        $out = [];
        foreach ($rows as $i => $row) {
            $v = $row['embedding'] ?? [];
            if (! $v || ! is_array($v) || ! array_is_list($v) || count($v) > 8192 || count(array_filter($v, 'is_numeric')) !== count($v)) {
                throw new RuntimeException('Invalid vector');
            }
            $norm = sqrt(array_sum(array_map(fn ($n) => $n * $n, $v)));
            if (! $norm || ! is_finite($norm)) {
                throw new RuntimeException('Invalid norm');
            }
            $out[$row['index'] ?? $i] = array_map(fn ($n) => $n / $norm, $v);
        }
        ksort($out);
        if (! array_is_list($out) || count($out) !== count($texts)) {
            throw new RuntimeException('Invalid indices');
        }

        return $out;
    }

    /** Attach decoded media pointer; media shows only above the
     *  relevance threshold so a wrong image never reaches the user. */
    public static function withMedia(array $row): array
    {
        $media = json_decode((string) ($row['media_meta'] ?? ''), true);
        unset($row['media_meta']);
        if (is_array($media) && (float) ($row['score'] ?? 0) >= (float) config('legal.media.min_score', 0.55)) {
            $row['media'] = $media;
        }

        return $row;
    }

    public function find(LegalSetting $bot, string $query): array
    {
        $rows = DB::table('knowledge_chunks as k')->join('legal_sources as s', 's.id', '=', 'k.source_id')->where('s.bot_id', $bot->id)->where('s.active', true)->where('s.index_state', 'ready')->where('k.profile', $this->profile($bot));
        if (! $rows->exists()) {
            return [];
        }
        $vector = $this->embed($bot, [$query])[0];
        if (DB::getDriverName() === 'pgsql') {
            $rows->selectRaw('1 - (k.embedding <=> ?::vector) as score', [json_encode($vector)]);
        } elseif (! method_exists(DB::connection()->getPdo(), 'sqliteCreateFunction')) {
            // Some PHP builds ship pdo_sqlite without the UDF registration
            // method; score in PHP instead of silently returning no refs.
            return $rows->addSelect('s.id as source_id', 's.title', 's.url', 's.source_type', 'k.excerpt as text', 'k.media_meta', 'k.tutorial_id', 'k.tutorial_step_id', 'k.step_position', 'k.article_id', 'k.qa_id', 'k.embedding')->get()
                ->map(function ($row) use ($vector) {
                    $data = json_decode($row->embedding, true);
                    $row->score = is_array($data) && count($data) === count($vector)
                        ? array_sum(array_map(fn ($n, $i) => $n * $vector[$i], $data, array_keys($data)))
                        : -1;
                    unset($row->embedding);

                    return $row;
                })
                ->filter(fn ($row) => $row->score >= 0.45)
                ->sortByDesc('score')->take(8)
                ->map(fn ($row) => self::withMedia((array) $row))->values()->all();
        } else {
            DB::connection()->getPdo()->sqliteCreateFunction('vector_similarity', static function ($value) use ($vector) {
                $data = json_decode($value, true);
                if (count($data) !== count($vector)) {
                    return -1;
                }
                $score = 0;
                foreach ($data as $i => $n) {
                    $score += $n * $vector[$i];
                }

                return $score;
            }, 1);
            $rows->selectRaw('vector_similarity(k.embedding) as score');
        }

        return $rows->addSelect('s.id as source_id', 's.title', 's.url', 's.source_type', 'k.excerpt as text', 'k.media_meta', 'k.tutorial_id', 'k.tutorial_step_id', 'k.step_position', 'k.article_id', 'k.qa_id')->orderByDesc('score')->limit(8)->get()->filter(fn ($row) => $row->score >= 0.45)->map(fn ($row) => self::withMedia((array) $row))->values()->all();
    }
}
