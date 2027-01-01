<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CannedReply extends Model
{
    protected $fillable = ['organization_id', 'title', 'body', 'owner_id', 'valid_until'];

    protected $casts = ['valid_until' => 'date', 'last_hit_at' => 'datetime'];
}
