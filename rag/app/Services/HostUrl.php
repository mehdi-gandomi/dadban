<?php

namespace App\Services;

/**
 * Both spellings of a host-local service must work in both run modes:
 *  - dadban in Docker, service on Windows (Open WebUI :3090, Ollama :11434):
 *    a saved http://localhost:3090/api is translated to
 *    http://host.docker.internal:3090/api, because localhost inside a
 *    container is the container itself (cURL error 7).
 *  - dadban native on Windows: a saved host.docker.internal address is
 *    translated back to localhost, which native Windows cannot resolve.
 * Remote https URLs and compose service names (openwebui:8080) pass through.
 */
class HostUrl
{
    public static function inDocker(): bool
    {
        $override = env('DADBAN_IN_DOCKER');
        if ($override !== null && $override !== '') {
            return filter_var($override, FILTER_VALIDATE_BOOLEAN);
        }

        return file_exists('/.dockerenv');
    }

    public static function resolve(?string $url, ?bool $inDocker = null): ?string
    {
        if ($url === null || trim($url) === '') {
            return $url;
        }
        $parts = parse_url(trim($url));
        if ($parts === false || empty($parts['host'])) {
            return $url;
        }
        $host = strtolower(trim($parts['host'], '[]'));
        $inDocker ??= self::inDocker();
        $loopback = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if ($inDocker && $loopback) {
            $host = 'host.docker.internal';
        } elseif (! $inDocker && $host === 'host.docker.internal') {
            $host = 'localhost';
        } else {
            return $url;
        }
        $out = ($parts['scheme'] ?? 'http').'://';
        if (! empty($parts['user'])) {
            $out .= $parts['user'].(isset($parts['pass']) ? ':'.$parts['pass'] : '').'@';
        }
        $out .= $host.(isset($parts['port']) ? ':'.$parts['port'] : '');
        $out .= $parts['path'] ?? '';
        if (! empty($parts['query'])) {
            $out .= '?'.$parts['query'];
        }
        if (! empty($parts['fragment'])) {
            $out .= '#'.$parts['fragment'];
        }

        return $out;
    }
}
