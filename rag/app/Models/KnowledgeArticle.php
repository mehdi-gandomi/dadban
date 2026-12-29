<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeArticle extends Model
{
    protected $fillable = ['bot_id', 'title', 'slug', 'summary', 'body', 'category', 'tags', 'status', 'external_url', 'cover_source_id'];

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'article_id');
    }

    public function cover()
    {
        return $this->belongsTo(LegalSource::class, 'cover_source_id');
    }

    public function publicUrl(): string
    {
        return $this->external_url ?: url('/articles/'.$this->slug);
    }
}
