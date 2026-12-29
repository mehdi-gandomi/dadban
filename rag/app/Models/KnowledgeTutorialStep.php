<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeTutorialStep extends Model
{
    protected $fillable = ['tutorial_id', 'position', 'title', 'body', 'safety', 'video_start', 'video_end'];

    public function tutorial(): BelongsTo
    {
        return $this->belongsTo(KnowledgeTutorial::class, 'tutorial_id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'tutorial_step_id');
    }
}
