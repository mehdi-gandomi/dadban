<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Small key/value settings editable from the panel (for example the
 * active speech-to-text provider). Secrets never belong here; API keys
 * stay in .env only.
 */
class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $fallback = null): ?string
    {
        try {
            if (! Schema::hasTable('app_settings')) {
                return $fallback;
            }

            $value = static::where('key', $key)->value('value');

            return $value === null || $value === '' ? $fallback : $value;
        } catch (Throwable) {
            return $fallback;
        }
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
