<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalMessage extends Model
{
    protected $fillable = ['body', 'role', 'refs'];

    protected $casts = ['refs' => 'array'];
}
