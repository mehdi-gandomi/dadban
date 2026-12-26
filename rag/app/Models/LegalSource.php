<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalSource extends Model
{
    protected $fillable = ['bot_id', 'title', 'url', 'body', 'active', 'source_type', 'content_hash', 'auto_sync', 'synced_at', 'index_state', 'index_error'];

    public function versions()
    {
        return $this->hasMany(SourceVersion::class, 'source_id')->latest();
    }
}
