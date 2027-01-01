<?php

namespace App\Jobs;

use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\ApproxVectorIndex;
use App\Services\ErrorRecorder;
use App\Services\IndexerEngine;
use App\Services\IndexFairQueue;
use App\Services\MediaIndexer;
use App\Services\ModelGateway;
use App\Services\PersianText;
use App\Services\VectorSearch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IndexSource implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Seconds a single attempt may run; large law PDFs need far more than
     *  Laravel's 60s default (the queue worker timeout must exceed this). */
    public int $timeout = 3600;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(public int $id, public string $revision)
    {
        $this->timeout = max(60, (int) config('legal.indexing.timeout', 3600));
    }

    public static function schedule(LegalSource $source, bool $resume = false): void
    {
        $bot = LegalSetting::findOrFail($source->bot_id);
        $ready = $source->active && $bot->embedding_model;
        // Resume (retry after timeout/failure) keeps the revision and the
        // chunks already embedded, so indexing continues where it stopped
        // instead of paying for every chunk again from zero.
        if (! $resume || ! $source->revision) {
            $source->revision = (string) Str::uuid();
            DB::table('knowledge_chunks')->where('source_id', $source->id)->delete();
        }
        // A ready-made video must never crash the seeder (or a sync queue)
        // on a runtime without ffmpeg: keep the file, mark the Persian
        // reason, and let a later retry index it once ffmpeg exists.
        if ($ready && $source->source_type === 'video' && ! MediaIndexer::ffmpegAvailable()) {
            $source->index_state = 'failed';
            $source->index_error = __('media.ffmpeg_missing');
            $source->save();

            return;
        }
        $source->index_state = $ready ? 'pending' : 'off';
        $source->index_error = null;
        $source->save();
        if ($ready) {
            // Fair queue: per-org concurrency cap + higher-plan
            // priority queue (index-high before index).
            $fair = app(IndexFairQueue::class);
            $fair->register($source, $bot);
            self::dispatch($source->id, $source->revision)
                ->onQueue($fair->queueName($bot))->afterCommit();
        }
    }

    public function handle(VectorSearch $vectors): void
    {
        $source = LegalSource::where('revision', $this->revision)->find($this->id);
        if (! $source || ! $source->active) {
            return;
        }
        $bot = LegalSetting::findOrFail($source->bot_id);
        // Per-org concurrency cap: release back to the queue instead
        // of starving other organizations. Sync/local runs never wait.
        $fair = app(IndexFairQueue::class);
        if (! $fair->tryAcquire($source, $bot)) {
            if (config('queue.default') !== 'sync' && $this->job) {
                $this->release(20);
            }

            return;
        }
        LegalSource::where('revision', $this->revision)->whereKey($this->id)->update(['index_state' => 'chunking']);
        $started = hrtime(true);
        $timings = ['chunking_ms' => 0, 'embedding_ms' => 0, 'storage_ms' => 0, 'total_ms' => 0, 'chunks' => 0];
        try {
            // Article-aware chunking on OCR-cleaned text; fixed windows
            // mixed unrelated articles and hurt retrieval quality.
            $mediaSegments = [];
            $chunkStarted = hrtime(true);
            if ($source->isMedia()) {
                $mediaSegments = app(MediaIndexer::class)->segments($source, $bot);
                $pairs = array_map(fn ($segment) => ['text' => $segment['text'], 'parent' => $segment['text']], $mediaSegments);
                LegalSource::whereKey($source->id)->update(['body' => implode("\n\n", array_column($pairs, 'text'))]);
            } else {
                $pairs = app(IndexerEngine::class)->chunkPairs($source->body);
            }
            $chunks = array_column($pairs, 'text');
            $timings['chunking_ms'] = (int) round((hrtime(true) - $chunkStarted) / 1_000_000);
            $timings['chunks'] = count($chunks);
            $profile = $vectors->profile($bot);
            // Chunks from an earlier attempt (same revision + profile) are
            // already embedded: skip them so a timeout/retry resumes.
            // A different profile means the embedding model changed, so
            // those vectors are stale and must go.
            DB::table('knowledge_chunks')->where('source_id', $source->id)->where('profile', '!=', $profile)->delete();
            $done = [];
            foreach (DB::table('knowledge_chunks')->where('source_id', $source->id)->pluck('excerpt') as $excerpt) {
                $done[$excerpt] = ($done[$excerpt] ?? 0) + 1;
            }
            $pending = [];
            foreach ($chunks as $index => $part) {
                if (($done[$part] ?? 0) > 0) {
                    $done[$part]--;

                    continue;
                }
                $pending[] = $index;
            }
            $pendingTexts = array_map(fn ($index) => $chunks[$index], $pending);
            LegalSource::where('revision', $this->revision)->whereKey($this->id)->update(['index_state' => 'embedding']);
            $batchSize = max(1, (int) config('legal.indexing.batch', 32));
            $concurrency = max(1, min(8, (int) config('legal.indexing.concurrency', 4)));
            foreach (array_chunk(array_chunk($pending, $batchSize), $concurrency) as $group) {
                if (! LegalSource::where('revision', $this->revision)->whereKey($this->id)->exists()) {
                    $fair->finish($source, 'cancelled');

                    return; // cancelled or superseded mid-index
                }
                $groupTexts = array_map(fn ($batch) => array_map(fn ($index) => $chunks[$index], $batch), $group);
                $embedStarted = hrtime(true);
                $embedded = $vectors->embedBatches($bot, array_map(
                    fn ($batch) => array_map(fn ($part) => $source->title."\n".$part, $batch),
                    $groupTexts
                ));
                $timings['embedding_ms'] += (int) round((hrtime(true) - $embedStarted) / 1_000_000);
                // Save each batch immediately: progress (ready/total chunks)
                // moves live and a later timeout loses at most one group.
                if (! LegalSource::where('revision', $this->revision)->whereKey($this->id)->exists()) {
                    return; // superseded by a newer schedule()
                }
                foreach ($group as $g => $batch) {
                    $records = [];
                    foreach ($batch as $n => $index) {
                        $record = ['source_id' => $source->id, 'profile' => $profile, 'excerpt' => $chunks[$index], 'embedding' => json_encode($embedded[$g][$n]),
                            'media_meta' => isset($mediaSegments[$index]) ? json_encode($mediaSegments[$index]['media'], JSON_UNESCAPED_UNICODE) : null,
                            'tutorial_id' => $source->tutorial_id, 'tutorial_step_id' => $source->tutorial_step_id, 'step_position' => $source->step_position, 'article_id' => $source->article_id, 'qa_id' => $source->qa_id];
                        if (Schema::hasColumn('knowledge_chunks', 'parent_text')) {
                            $record['parent_text'] = $pairs[$index]['parent'] ?? $chunks[$index];
                            $record['search_text'] = PersianText::normalize($source->title.' '.$chunks[$index]);
                            $record['chunk_index'] = $index;
                        }
                        if (Schema::hasColumn('knowledge_chunks', 'heading_path')) {
                            $record['heading_path'] = $pairs[$index]['heading_path'] ?? null;
                            $record['char_start'] = $pairs[$index]['char_start'] ?? null;
                            $record['char_end'] = $pairs[$index]['char_end'] ?? null;
                        }
                        $records[] = $record;
                    }
                    $storageStarted = hrtime(true);
                    DB::table('knowledge_chunks')->insert($records);
                    $timings['storage_ms'] += (int) round((hrtime(true) - $storageStarted) / 1_000_000);
                }
            }
            $timings['total_ms'] = (int) round((hrtime(true) - $started) / 1_000_000);
            $ready = ['index_state' => 'ready', 'index_error' => null];
            if (Schema::hasColumn('legal_sources', 'index_timings')) {
                $ready['index_timings'] = json_encode($timings);
            }
            LegalSource::where('revision', $this->revision)->whereKey($this->id)->update($ready);
            $fair->finish($source);
            // Large-bot approximate index: guarded no-op unless the
            // bot enabled it, is above threshold, and runs on pgsql.
            try {
                app(ApproxVectorIndex::class)->ensure($bot);
            } catch (\Throwable) {
            }
        } catch (\Throwable $e) {
            // Let the queue retry (chunks saved so far stay saved); only the
            // final attempt marks the source failed.
            $attempts = 1;
            try {
                $attempts = $this->attempts();
            } catch (\Throwable) {
            }
            if ($attempts < $this->tries) {
                throw $e;
            }
            app(IndexFairQueue::class)->finish($source, 'cancelled');
            $this->failed($e);
        }
    }

    public function failed(?\Throwable $e = null): void
    {
        $bot = LegalSetting::find(LegalSource::where('revision', $this->revision)->value('bot_id'));
        $message = $this->persianError($bot, $e);
        if ($e) {
            app(ErrorRecorder::class)->record('embedding', $e, $bot?->id, null, ['source_id' => $this->id, 'message' => $message]);
        }
        LegalSource::where('revision', $this->revision)->update([
            'index_state' => 'failed',
            'index_error' => $message,
        ]);
    }

    /** Clear Persian cause for the panel; raw detail stays after the label. */
    private function persianError(?LegalSetting $bot, ?\Throwable $e): string
    {
        $service = $bot?->embeddingService?->name
            ?: ['avalai' => 'AvalAI', 'openai' => 'OpenAI', 'custom' => __('ui.bot.custom_service'), 'ollama' => __('ui.index_source.s1')][$bot?->embedding_provider ?? '']
            ?? ($bot?->embedding_provider ?: __('ui.index_source.s2'));
        $who = __('ui.index_source.s3').$service.($bot?->embedding_provider ? ' ('.$bot->embedding_provider.')' : '')
            .($bot?->embedding_model ? __('ui.index_source.s4').$bot->embedding_model : '');
        $detail = $e ? $e->getMessage() : __('ui.index_source.s5');
        $status = $e instanceof RequestException ? $e->response->status() : (preg_match('/HTTP (\d{3})/', $detail, $m) ? (int) $m[1] : null);
        $cause = match (true) {
            str_contains($detail, 'INDEXER_DOWN') => __('knowledge.indexer_down'),
            str_contains($detail, 'has timed out') || str_contains($detail, 'TimeoutExceeded') => __('ui.index_source.s17').$this->timeout.__('ui.index_source.s18'),
            $e instanceof ConnectionException || str_contains($detail, 'cURL error 28') => __('ui.index_source.s6').ModelGateway::embeddingTimeout().__('ui.index_source.s7'),
            in_array($status, [401, 403], true) => __('ui.index_source.s8'),
            $status === 400 => __('ui.index_source.s16'),
            $status === 404 => __('ui.index_source.s9'),
            $status === 429 => __('ui.index_source.s10'),
            $status !== null && $status >= 500 => __('ui.index_source.s11'),
            str_contains($detail, 'Missing key') => __('ui.index_source.s12'),
            default => __('ui.index_source.s13'),
        };

        return $who.' '.$cause.__('ui.index_source.s14').$detail.__('ui.index_source.s15').now()->toDateTimeString();
    }
}
