<?php

namespace App\Services;

use App\Models\LegalSetting;

/** Ready فروش‌یار templates. Sample data ships as ready CSV files in code;
 *  applying a template only imports that file, nothing is generated. */
class CatalogTemplate
{
    public function apply(LegalSetting $bot, string $template): array
    {
        $file = match ($template) {
            'clothing' => database_path('seeders/assets/catalog-clothing-sample.csv'),
            'service' => database_path('seeders/assets/catalog-service-sample.csv'),
            default => null,
        };
        if (! $file || ! is_file($file)) {
            return ['ok' => false, 'imported' => 0, 'errors' => []];
        }
        $bot->forceFill(['access_catalog' => true])->save();

        return app(CatalogSales::class)->importCsv($bot, (string) file_get_contents($file));
    }
}
