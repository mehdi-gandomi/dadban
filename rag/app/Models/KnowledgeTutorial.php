<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeTutorial extends Model
{
    protected $fillable = ['bot_id', 'title', 'description', 'tags', 'category', 'model_name', 'active', 'status', 'slug', 'main_video_source_id'];

    protected $casts = ['active' => 'boolean'];

    public function steps(): HasMany
    {
        return $this->hasMany(KnowledgeTutorialStep::class, 'tutorial_id')->orderBy('position');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'tutorial_id');
    }

    public function publicUrl(): string
    {
        return url('/tutorials/'.$this->slug);
    }

    public function mainVideo()
    {
        return $this->belongsTo(LegalSource::class, 'main_video_source_id');
    }
}
