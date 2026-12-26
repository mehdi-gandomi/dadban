<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McpServer extends Model
{
    protected $fillable = ['bot_id', 'name', 'url', 'command', 'enabled', 'tools', 'last_tested_at', 'last_status'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'tools' => 'array', 'last_tested_at' => 'datetime'];
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(LegalSetting::class, 'bot_id');
    }
}
