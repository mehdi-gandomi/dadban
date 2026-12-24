<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected $casts = ['tags' => 'array', 'assigned_at' => 'datetime', 'first_response_at' => 'datetime', 'resolved_at' => 'datetime', 'sla_due_at' => 'datetime'];

    public function notes(): HasMany
    {
        return $this->hasMany(InternalNote::class)->latest();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(LegalMessage::class)->orderBy('id');
    }
}
