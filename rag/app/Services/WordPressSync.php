<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WordPressSync
{
    /** Sync public WordPress posts/pages into knowledge sources. */
    public function sync(LegalSetting $bot, string $siteUrl): int
    {
        $base = rtrim($siteUrl, '/');
        if (! str_starts_with($base, 'https://')) {
            throw new RuntimeException(__('ui.knowledge_sync.s1'));
        }
        $count = 0;
        foreach (['posts', 'pages'] as $type) {
            $response = Http::withoutRedirecting()->timeout(20)->get($base.'/wp-json/wp/v2/'.$type, ['per_page' => 20]);
            if (! $response->successful()) {
                continue;
            }
            foreach ((array) $response->json() as $item) {
                $title = trim(strip_tags($item['title']['rendered'] ?? ''));
                $body = trim(preg_replace('/\s+/u', ' ', strip_tags($item['content']['rendered'] ?? '')));
                if ($title === '' || mb_strlen($body) < 50) {
                    continue;
                }
                $source = LegalSource::updateOrCreate(
                    ['bot_id' => $bot->id, 'url' => $item['link'] ?? $base],
                    ['title' => $title, 'body' => $body, 'active' => true, 'source_type' => 'wordpress',
                        'auto_sync' => true, 'content_hash' => hash('sha256', $body), 'synced_at' => now()]
                );
                if ($source->wasRecentlyCreated || $source->wasChanged(['title', 'body', 'active'])) {
                    IndexSource::schedule($source);
                }
                $count++;
            }
        }

        return $count;
    }
}
