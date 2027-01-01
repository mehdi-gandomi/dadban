<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\LegalSetting;
use Illuminate\Support\Facades\Schema;

/**
 * Engine selection (docs/engine-spec-fa.md §3): bot setting wins, then
 * organization default (panel), then env, then Laravel. Switching in the
 * panel takes effect on the next request — no file edit, no restart.
 */
class EngineSettings
{
    public const PROCESSING = ['auto', 'laravel', 'python', 'mineru'];
    public const EMBEDDING = ['provider', 'python-provider', 'python-local'];
    public const SEARCH = ['laravel', 'python'];
    public const TIERS = ['flash', 'basic', 'standard', 'advanced'];

    public static function orgDefault(string $key): ?string
    {
        return AppSetting::get('engine_default_'.$key);
    }

    public static function setOrgDefault(string $key, ?string $value): void
    {
        AppSetting::put('engine_default_'.$key, $value ?: null);
    }

    private static function pick(?LegalSetting $bot, string $column, string $key, array $allowed, string $fallback): string
    {
        $value = null;
        if ($bot && Schema::hasColumn('legal_settings', $column)) {
            $value = $bot->{$column} ?: null;
        }
        $value ??= self::orgDefault($key);
        $value ??= (string) config('legal.indexing.engines.'.$key, '');
        // Legacy switches keep working until the panel choice is saved.
        if (($value === null || $value === '') && $bot) {
            $value = match ($key) {
                'processing' => ($bot->rag_python_extract ?? false) ? 'python' : null,
                'embedding' => ($bot->rag_local_embedding ?? false) ? 'python-local' : null,
                default => null,
            };
        }

        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    public static function processing(?LegalSetting $bot = null): string
    {
        return self::pick($bot, 'engine_processing', 'processing', self::PROCESSING, 'auto');
    }

    public static function embedding(?LegalSetting $bot = null): string
    {
        return self::pick($bot, 'engine_embedding', 'embedding', self::EMBEDDING, 'python-provider');
    }

    public static function search(?LegalSetting $bot = null): string
    {
        return self::pick($bot, 'engine_search', 'search', self::SEARCH, 'python');
    }

    public static function mineruEnabled(?LegalSetting $bot = null): bool
    {
        if ($bot && Schema::hasColumn('legal_settings', 'mineru_enabled') && $bot->mineru_enabled !== null) {
            return (bool) $bot->mineru_enabled;
        }
        $org = self::orgDefault('mineru_enabled');
        if ($org !== null) {
            return filter_var($org, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('legal.indexing.engines.mineru_enabled', true);
    }

    public static function mineruTier(?LegalSetting $bot = null): string
    {
        $tier = ($bot && Schema::hasColumn('legal_settings', 'mineru_tier') ? $bot->mineru_tier : null)
            ?: self::orgDefault('mineru_tier')
            ?: (string) config('legal.indexing.engines.mineru_tier', 'flash');

        return in_array($tier, self::TIERS, true) ? $tier : 'flash';
    }

    public static function fallback(?LegalSetting $bot = null): bool
    {
        if ($bot && Schema::hasColumn('legal_settings', 'engine_fallback') && $bot->engine_fallback !== null) {
            return (bool) $bot->engine_fallback;
        }
        $org = self::orgDefault('fallback');
        if ($org !== null) {
            return filter_var($org, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('legal.indexing.indexer_fallback', true);
    }

    /** Effective settings for one bot, for the panel and reports. */
    public static function effective(?LegalSetting $bot = null): array
    {
        return [
            'processing' => self::processing($bot),
            'embedding' => self::embedding($bot),
            'search' => self::search($bot),
            'mineru_enabled' => self::mineruEnabled($bot),
            'mineru_tier' => self::mineruTier($bot),
            'fallback' => self::fallback($bot),
        ];
    }
}
