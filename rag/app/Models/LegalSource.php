<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LegalSource extends Model
{
    /** Chunking used by IndexSource: 800-char chunks advancing 700 chars (100 overlap). */
    public const CHUNK_SIZE = 800;

    public const CHUNK_STEP = 700;

    protected $fillable = ['bot_id', 'title', 'url', 'body', 'active', 'source_type', 'content_hash', 'auto_sync', 'synced_at', 'index_state', 'index_error'];

    public function indexProgress(?int $readyChunks = null): int
    {
        if (in_array($this->index_state, ['ready', 'done'], true)) {
            return 100;
        }
        $readyChunks ??= $this->readyChunkCount();
        if ($readyChunks > 0) {
            return min(99, (int) round($readyChunks / $this->totalChunkEstimate($readyChunks) * 100));
        }

        // Real progress: chunks are saved batch by batch, so the percent
        // above moves as embedding proceeds. Before the first batch lands
        // only a small stage value is shown (never a fake 70%).
        return match ($this->index_state) {
            'embedding' => 5,
            'chunking' => 3,
            'pending' => 1,
            default => 0,
        };
    }

    public function readyChunkCount(): int
    {
        return (int) DB::table('knowledge_chunks')->where('source_id', $this->id)->count();
    }

    /**
     * Exact chunk count for the body under IndexSource chunking, so the
     * ready count can never exceed the total (previously the estimate
     * divided by 1050 while chunking advances 700 chars, showing e.g.
     * 6 ready of about 4). When indexing finished, the stored chunks
     * are the total.
     */
    public function totalChunkEstimate(?int $readyChunks = null): int
    {
        $readyChunks ??= $this->readyChunkCount();
        if (in_array($this->index_state, ['ready', 'done'], true) && $readyChunks > 0) {
            return $readyChunks;
        }
        $length = mb_strlen((string) $this->body);
        $estimate = $length <= self::CHUNK_SIZE
            ? 1
            : 1 + (int) ceil(($length - self::CHUNK_SIZE) / self::CHUNK_STEP);

        return max($estimate, $readyChunks, 1);
    }

    public function versions()
    {
        return $this->hasMany(SourceVersion::class, 'source_id')->latest();
    }
}
