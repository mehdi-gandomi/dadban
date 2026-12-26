<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LegalSource extends Model
{
    protected $fillable = ['bot_id', 'title', 'url', 'body', 'active', 'source_type', 'content_hash', 'auto_sync', 'synced_at', 'index_state', 'index_error'];

    public function indexProgress(): int
    {
        return match ($this->index_state) {
            'ready', 'done' => 100,
            'embedding' => 70,
            'chunking' => 35,
            'pending' => 10,
            default => 0,
        };
    }

    public function readyChunkCount(): int
    {
        return (int) DB::table('knowledge_chunks')->where('source_id', $this->id)->count();
    }

    public function totalChunkEstimate(): int
    {
        return max(1, (int) ceil(mb_strlen((string) $this->body) / 1050));
    }

    public function versions()
    {
        return $this->hasMany(SourceVersion::class, 'source_id')->latest();
    }
}
