<?php

namespace App\Models;

use App\Jobs\IndexSource;
use Illuminate\Database\Eloquent\Model;

class LegalSetting extends Model
{
    protected $fillable = ['stream', 'embedding_provider', 'embedding_model', 'provider', 'model', 'dadras', 'name', 'color', 'welcome', 'origins', 'instructions', 'enabled'];

    protected $attributes = ['dadras' => true, 'provider' => 'avalai', 'name' => 'دادبان', 'color' => '#18564c', 'welcome' => 'سلام، دربارهٔ کدام قانون سؤال دارید؟'];

    protected static function booted(): void
    {
        static::updated(function (self $bot) {
            if ($bot->wasChanged(['embedding_provider', 'embedding_model'])) {
                LegalSource::where('bot_id', $bot->id)->eachById(fn ($source) => IndexSource::schedule($source));
            }
        });
    }

    public static function current(): self
    {
        return self::find(1) ?? new self;
    }
}
