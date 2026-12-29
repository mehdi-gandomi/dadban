<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeQa extends Model
{
    protected $fillable = ['bot_id', 'question', 'variants', 'answer', 'category', 'tags', 'active', 'related_article_id', 'related_tutorial_id', 'related_url'];

    protected $casts = ['active' => 'boolean'];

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
