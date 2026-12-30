<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogProduct extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['variants' => 'array', 'price_toman' => 'integer', 'stock' => 'integer'];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(LegalSetting::class, 'bot_id');
    }
}
