<?php

namespace App\Jobs;

use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\VectorSearch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IndexSource implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $id, public string $revision) {}

    public static function schedule(LegalSource $source): void
    {
        $bot = LegalSetting::findOrFail($source->bot_id);
        $ready = $source->active && $bot->embedding_model;
        $source->revision = (string) Str::uuid();
        $source->index_state = $ready ? 'pending' : 'off';
        $source->index_error = null;
        $source->save();
        DB::table('knowledge_chunks')->where('source_id', $source->id)->delete();
        if ($ready) {
            self::dispatch($source->id, $source->revision)->afterCommit();
        }
    }

    public function handle(VectorSearch $vectors): void
    {
        $source = LegalSource::where('revision', $this->revision)->find($this->id);
        if (! $source || ! $source->active) {
            return;
        }
        $bot = LegalSetting::findOrFail($source->bot_id);
        LegalSource::where('revision', $this->revision)->whereKey($this->id)->update(['index_state' => 'chunking']);
        try {
            $chunks = [];
            $text = $source->body;
            for ($i = 0,$len = mb_strlen($text); $i < $len; $i += LegalSource::CHUNK_STEP) {
                $chunks[] = mb_substr($text, $i, LegalSource::CHUNK_SIZE);
                if ($i + LegalSource::CHUNK_SIZE >= $len) {
                    break;
                }
            }
            $records = [];
            LegalSource::where('revision', $this->revision)->whereKey($this->id)->update(['index_state' => 'embedding']);
            foreach (array_chunk($chunks, 8) as $batch) {
                $embeddings = $vectors->embed($bot, array_map(fn ($part) => $source->title."\n".$part, $batch));
                foreach ($batch as $n => $part) {
                    $records[] = ['source_id' => $source->id, 'profile' => $vectors->profile($bot), 'excerpt' => $part, 'embedding' => json_encode($embeddings[$n])];
                }
            }
            DB::transaction(function () use ($records) {
                if (! LegalSource::where('revision', $this->revision)->whereKey($this->id)->lockForUpdate()->first()) {
                    return;
                }
                DB::table('knowledge_chunks')->where('source_id', $this->id)->delete();
                foreach (array_chunk($records, 50) as $batch) {
                    DB::table('knowledge_chunks')->insert($batch);
                }
                LegalSource::where('revision', $this->revision)->update(['index_state' => 'ready', 'index_error' => null]);
            });
        } catch (\Throwable $e) {
            $this->failed($e);
        }
    }

    public function failed(?\Throwable $e = null): void
    {
        $bot = LegalSetting::find(LegalSource::where('revision', $this->revision)->value('bot_id'));
        $message = $this->persianError($bot, $e);
        if ($e) { app(\App\Services\ErrorRecorder::class)->record('embedding', $e, $bot?->id, null, ['source_id' => $this->id, 'message' => $message]); }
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
        $status = $e instanceof \Illuminate\Http\Client\RequestException ? $e->response->status() : (preg_match('/HTTP (\d{3})/', $detail, $m) ? (int) $m[1] : null);
        $cause = match (true) {
            $e instanceof \Illuminate\Http\Client\ConnectionException || str_contains($detail, 'cURL error 28') =>
                __('ui.index_source.s6').\App\Services\ModelGateway::embeddingTimeout().__('ui.index_source.s7'),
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
