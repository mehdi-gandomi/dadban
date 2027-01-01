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
        // Engine panel (docs/engine-spec-fa.md) wins; legacy panel key and
        // env remain as fallbacks so existing installs keep their choice.
        $processing = EngineSettings::processing();
        if ($processing !== 'laravel') {
            return 'python';
        }
        $panel = AppSetting::get('indexer_engine');
        $engine = $panel ?: (string) config('legal.indexing.engine', 'laravel');

        return $engine === 'python' ? 'python' : 'laravel';
    }

    /** @return array<int, string> */
    public function chunks(string $body): array
    {
        return array_column($this->chunkPairs($body), 'text');
    }

    /**
     * Parent-child pairs under the versioned contract
     * (PersianChunker::CONTRACT). The Python worker mirrors the same
     * contract; an older worker without parents still works because
     * the child becomes its own parent. Any worker failure falls back
     * to Laravel chunking unless fallback is disabled.
     *
     * @return array<int, array{text: string, parent: string}>
     */
    public function chunkPairs(string $body): array
    {
        if (self::engine() !== 'python') {
            return PersianChunker::parents($body);
        }
        try {
            $url = rtrim((string) config('legal.indexing.indexer_url', 'http://indexer:8091'), '/');
            $response = Http::timeout(120)->connectTimeout(5)
                ->post($url.'/chunk', ['text' => $body])->throw();
            $pairs = collect($response->json('chunks') ?? [])
                ->map(fn ($c) => [
                    'text' => trim((string) ($c['text'] ?? '')),
                    'parent' => trim((string) ($c['parent'] ?? '')) ?: trim((string) ($c['text'] ?? '')),
                ])
                ->filter(fn ($pair) => $pair['text'] !== '')->values()->all();
            if (! $pairs) {
                throw new RuntimeException('empty chunks from python indexer');
            }

            return $pairs;
        } catch (\Throwable $e) {
            if (EngineSettings::fallback()) {
                // Never silent: record, then chunk natively so indexing
                // still completes; panel error log shows the worker issue.
                app(ErrorRecorder::class)->record('indexer', $e);

                return PersianChunker::parents($body);
            }
            throw new RuntimeException('INDEXER_DOWN: '.$e->getMessage(), 0, $e);
        }
    }
}
