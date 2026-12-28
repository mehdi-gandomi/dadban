<?php

namespace App\Models;

use App\Jobs\DeliverChannelMessage;
use Illuminate\Database\Eloquent\Model;

class LegalMessage extends Model
{
    protected $fillable = ['body', 'role', 'refs'];

    protected $casts = ['refs' => 'array'];

    protected static function booted(): void
    {
        static::created(function (self $message) {
            if (in_array($message->role, ['bot', 'human'], true) && $message->consultation?->channel_identity_id) {
                $message->forceFill(['delivery_state' => 'pending'])->saveQuietly();
                DeliverChannelMessage::dispatch($message->id)->afterCommit();
            }
        });
    }

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
    }
}
