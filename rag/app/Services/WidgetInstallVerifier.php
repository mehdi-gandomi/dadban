<?php

namespace App\Services;

use App\Models\LegalSetting;
use App\Models\Organization;
use Illuminate\Support\Facades\Http;

class WidgetInstallVerifier
{
    /** @return array{ok:bool, reason:string} */
    public function verify(Organization $org, string $url): array
    {
        $bot = $org->bots()->orderBy('id')->first();
        if (! $bot) {
            return ['ok' => false, 'reason' => 'no_bot'];
        }
        $parts = parse_url($url);
        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return ['ok' => false, 'reason' => 'invalid_url'];
        }
        $host = strtolower($parts['host']);
        // SSRF guard: never fetch private/local targets from a customer URL.
        if ($host === 'localhost' || str_ends_with($host, '.local')) {
            return ['ok' => false, 'reason' => 'private_host'];
        }
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if ($ip && filter_var($ip, FILTER_VALIDATE_IP) && ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['ok' => false, 'reason' => 'private_host'];
        }
        try {
            $response = Http::timeout(8)->connectTimeout(4)->withOptions(['allow_redirects' => ['max' => 3]])
                ->get($url);
        } catch (\Throwable) {
            return ['ok' => false, 'reason' => 'unreachable'];
        }
        if (! $response->successful()) {
            return ['ok' => false, 'reason' => 'http_'.$response->status()];
        }
        $body = $response->body();
        $found = str_contains($body, '/embed/'.$bot->id.'/widget.js') || str_contains($body, 'data-danagoo-bot="'.$bot->id.'"')
            || str_contains($body, '/widget/'.$bot->id);
        if ($found) {
            $org->forceFill(['widget_domain' => $host, 'widget_verified_at' => now()])->save();

            return ['ok' => true, 'reason' => 'found'];
        }

        return ['ok' => false, 'reason' => 'script_not_found'];
    }

    public function embedCode(LegalSetting $bot): string
    {
        return '<script src="'.url('/embed/'.$bot->id.'/widget.js').'" data-danagoo-bot="'.$bot->id.'" async></script>';
    }
}
