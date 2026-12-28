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
 *
 * Provider URL guard: HTTPS anywhere; plain HTTP only for loopback,
 * Docker host/compose names and RFC1918 LAN IPs (self-hosted Open WebUI /
 * Ollama on the user's own network, e.g. http://192.168.1.101:3090/api
 * when the Docker host gateway does not reach Windows). Public HTTP and
 * link-local/cloud-metadata addresses (169.254.0.0/16, fe80::/10,
 * metadata.google.internal) stay blocked in both schemes.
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

    /** Whether a provider/service base URL may be called server-side. */
    public static function isAllowedProviderUrl(?string $url): bool
    {
        $parts = parse_url(trim((string) $url));
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        $host = rtrim(strtolower(trim($parts['host'], '[]')), '.');
        if ($host === 'metadata.google.internal' || $host === 'metadata') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($host);
            // Link-local / cloud metadata: never, in either scheme.
            if (($long & 0xFFFF0000) === ip2long('169.254.0.0')) {
                return false;
            }
            if ($scheme === 'https') {
                return true;
            }
            if ($scheme !== 'http') {
                return false;
            }
            // Loopback 127/8 and RFC1918 private LAN ranges.
            return ($long & 0xFF000000) === ip2long('127.0.0.0')
                || ($long & 0xFF000000) === ip2long('10.0.0.0')
                || ($long & 0xFFF00000) === ip2long('172.16.0.0')
                || ($long & 0xFFFF0000) === ip2long('192.168.0.0');
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = inet_pton(AF_INET6, $host);
            // fe80::/10 link-local: never.
            if ($packed !== false && (ord($packed[0]) === 0xFE && (ord($packed[1]) & 0xC0) === 0x80)) {
                return false;
            }

            return $scheme === 'https' || ($scheme === 'http' && $host === '::1');
        }
        if ($scheme === 'https') {
            return true;
        }

        return $scheme === 'http'
            && in_array($host, ['localhost', 'host.docker.internal', 'openwebui'], true);
    }
}
