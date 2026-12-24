<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    public function messages(): HasMany
    {
        return $this->hasMany(LegalMessage::class)->orderBy('id');
    }
}
