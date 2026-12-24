<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageEvent extends Model
{
    protected $fillable = [
        'organization_id', 'bot_id', 'channel', 'provider', 'model',
        'input_tokens', 'output_tokens', 'embedding_tokens',
        'cost', 'currency', 'meta', 'consultation_id',
    ];

    protected $casts = ['meta' => 'array', 'cost' => 'decimal:6'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(LegalSetting::class, 'bot_id');
    }
}
