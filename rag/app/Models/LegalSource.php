<?php

namespace App\Models;

use App\Services\KnowledgeCache;
use App\Services\MediaIndexer;
use App\Services\PersianChunker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LegalSource extends Model
{
    /** Chunking used by IndexSource: 800-char chunks advancing 700 chars (100 overlap). */
    public const CHUNK_SIZE = 800;

    public const CHUNK_STEP = 700;

    protected $fillable = ['bot_id', 'title', 'url', 'body', 'active', 'source_type', 'content_hash', 'auto_sync', 'synced_at', 'index_state', 'index_error', 'media_path', 'media_mime', 'media_size', 'media_duration', 'media_meta', 'manual_tags', 'manual_description', 'tutorial_id', 'tutorial_step_id', 'step_position', 'article_id', 'qa_id', 'archived_at', 'archive_reason', 'archived_by', 'index_estimate', 'extraction_engine', 'extraction_reason'];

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
        $stagePercent = (int) ($this->mediaMeta()['stage_percent'] ?? 0);
        if ($stagePercent > 0 && in_array($this->index_state, ['analyzing', 'audio', 'transcribing', 'framing', 'vision'], true)) {
            return min(95, $stagePercent);
        }

        return match ($this->index_state) {
            'analyzing', 'audio', 'transcribing', 'framing', 'vision' => 10,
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
        $estimate = max(1, count(PersianChunker::chunks((string) $this->body)));

        return max($estimate, $readyChunks, 1);
    }

    public function isMedia(): bool
    {
        return in_array($this->source_type, ['image', 'video'], true);
    }

    public function mediaMeta(): array
    {
        $data = json_decode((string) $this->media_meta, true);

        return is_array($data) ? $data : [];
    }

    protected $casts = ['archived_at' => 'datetime', 'active' => 'boolean'];

    protected static function booted(): void
    {
        // Any content/visibility change bumps the bot knowledge
        // version, invalidating the repeated-question cache so an
        // edited source never returns a stale answer.
        static::updated(function (self $source) {
            if ($source->wasChanged(['body', 'title', 'active', 'archived_at'])) {
                app(KnowledgeCache::class)->bumpKnowledgeVersion($source->bot_id);
            }
        });
        static::deleted(function (self $source) {
            app(KnowledgeCache::class)->bumpKnowledgeVersion($source->bot_id);
        });
        // Deleting a media source deletes its files (original + frames).
        static::deleted(function (self $source) {
            if ($source->isMedia()) {
                $dir = MediaIndexer::mediaDir($source->id);
                if (is_dir($dir)) {
                    foreach (glob($dir.'/*') ?: [] as $file) {
                        @unlink($file);
                    }
                    @rmdir($dir);
                }
                if ($source->media_path) {
                    @unlink(storage_path('app/'.$source->media_path));
                }
            }
        });
    }

    public function tutorial()
    {
        return $this->belongsTo(KnowledgeTutorial::class, 'tutorial_id');
    }

    public function tutorialStep()
    {
        return $this->belongsTo(KnowledgeTutorialStep::class, 'tutorial_step_id');
    }

    public function article()
    {
        return $this->belongsTo(KnowledgeArticle::class, 'article_id');
    }

    public function qa()
    {
        return $this->belongsTo(KnowledgeQa::class, 'qa_id');
    }

    public function versions()
    {
        return $this->hasMany(SourceVersion::class, 'source_id')->latest();
    }
}
