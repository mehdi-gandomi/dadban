<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnansweredQuestion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_asked_at' => 'datetime', 'resolved_at' => 'datetime'];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(LegalSetting::class, 'bot_id');
    }
}
