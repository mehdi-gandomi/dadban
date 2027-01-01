<?php

namespace App\Services;

use App\Models\AppSetting;

/**
 * Product branding: name, logo and design tokens. Defaults come from
 * config/brand.php; panel settings override them at runtime so a
 * future rebrand needs no code edit.
 */
class Brand
{
    public static function name(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $key = $locale === 'fa' ? 'brand_name_fa' : 'brand_name_en';

        return AppSetting::get($key) ?: (string) config("brand.name.$locale", config('brand.name.fa'));
    }

    public static function logo(): string
    {
        return AppSetting::get('brand_logo') ?: (string) config('brand.logo');
    }

    public static function favicon(): string
    {
        return AppSetting::get('brand_favicon') ?: (string) config('brand.favicon', self::logo());
    }

    /** @return array<string, string> */
    public static function tokens(): array
    {
        $tokens = (array) config('brand.tokens', []);
        $overrides = json_decode((string) AppSetting::get('brand_tokens', ''), true);
        if (is_array($overrides)) {
            foreach ($overrides as $key => $value) {
                if (array_key_exists($key, $tokens) && is_string($value) && $value !== '') {
                    $tokens[$key] = $value;
                }
            }
        }

        return $tokens;
    }

    public static function token(string $key): string
    {
        return (string) (self::tokens()[$key] ?? '');
    }

    /** CSS custom properties block, the one place tokens become CSS. */
    public static function cssVariables(string $selector = ':root'): string
    {
        $lines = [];
        foreach (self::tokens() as $key => $value) {
            $lines[] = '--brand-'.str_replace('_', '-', $key).': '.$value.';';
        }
        $tokens = self::tokens();
        $lines[] = '--brand: '.$tokens['primary'].';';
        $lines[] = '--brand-gradient: linear-gradient(135deg, '.$tokens['gradient_from'].', '.$tokens['gradient_via'].' 55%, '.$tokens['gradient_to'].');';

        return $selector.' { '.implode(' ', $lines).' }';
    }
}
