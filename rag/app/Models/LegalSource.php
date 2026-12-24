<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalSource extends Model
{
    protected $fillable = ['title', 'url', 'body', 'active'];
}
