<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Chunking engine switch: Laravel native (default) or the optional
 * Python indexer worker (compose profile "indexer"). Both return the
 * same chunk texts; embedding/progress/storage stay in Laravel either
 * way. Panel setting wins over INDEXER_ENGINE env.
 */
class IndexerEngine
{
    public static function engine(): string
    {
        $panel = AppSetting::get('indexer_engine');
        $engine = $panel ?: (string) config('legal.indexing.engine', 'laravel');

        return $engine === 'python' ? 'python' : 'laravel';
    }

    /** @return array<int, string> */
    public function chunks(string $body): array
    {
        if (self::engine() !== 'python') {
            return PersianChunker::chunks($body);
        }
        try {
            $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
            $response = Http::timeout(120)->connectTimeout(5)
                ->post($url.'/chunk', ['text' => $body])->throw();
            $chunks = collect($response->json('chunks') ?? [])
                ->map(fn ($c) => trim((string) ($c['text'] ?? '')))
                ->filter()->values()->all();
            if (! $chunks) {
                throw new RuntimeException('empty chunks from python indexer');
            }

            return $chunks;
        } catch (\Throwable $e) {
            if (config('legal.indexing.indexer_fallback', true)) {
                // Never silent: record, then chunk natively so indexing
                // still completes; panel error log shows the worker issue.
                app(ErrorRecorder::class)->record('indexer', $e);

                return PersianChunker::chunks($body);
            }
            throw new RuntimeException('INDEXER_DOWN: '.$e->getMessage(), 0, $e);
        }
    }
}
