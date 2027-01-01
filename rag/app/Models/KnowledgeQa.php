<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeQa extends Model
{
    protected $fillable = ['bot_id', 'question', 'variants', 'answer', 'category', 'tags', 'active', 'related_article_id', 'related_tutorial_id', 'related_url', 'owner_id', 'valid_until'];

    protected $casts = ['active' => 'boolean', 'valid_until' => 'date', 'last_hit_at' => 'datetime'];

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->isPast();
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'qa_id');
    }

    public function relatedArticle()
    {
        return $this->belongsTo(KnowledgeArticle::class, 'related_article_id');
    }

    public function relatedTutorial()
    {
        return $this->belongsTo(KnowledgeTutorial::class, 'related_tutorial_id');
    }
}
