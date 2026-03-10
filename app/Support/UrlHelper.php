<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UrlHelper
{
    public static function toRelativeIfSameHost(Request $request, ?string $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return $url;
        }

        if (! Str::startsWith($url, ['http://', 'https://'])) {
            return $url;
        }

        $parsedUrl = parse_url($url);

        if (! isset($parsedUrl['host'])) {
            return $url;
        }

        $currentHost = $request->getHost();
        $currentScheme = $request->getScheme();
        $currentPort = $request->getPort() ?? self::defaultPort($currentScheme);

        $urlScheme = $parsedUrl['scheme'] ?? null;
        $urlPort = $parsedUrl['port'] ?? self::defaultPort($urlScheme);
        $urlHost = $parsedUrl['host'];

        if ($urlHost === $currentHost && $urlPort === $currentPort) {
            $path = $parsedUrl['path'] ?? '/';
            $query = isset($parsedUrl['query']) ? '?'.$parsedUrl['query'] : '';
            $fragment = isset($parsedUrl['fragment']) ? '#'.$parsedUrl['fragment'] : '';

            return $path.$query.$fragment;
        }

        return $url;
    }

    public static function sanitizeInternalRedirect(Request $request, ?string $url): ?string
    {
        $relativeUrl = self::toRelativeIfSameHost($request, $url);

        if (! is_string($relativeUrl) || $relativeUrl === '') {
            return null;
        }

        if (Str::startsWith($relativeUrl, ['http://', 'https://', '//'])) {
            return null;
        }

        if (! Str::startsWith($relativeUrl, '/')) {
            return null;
        }

        return $relativeUrl;
    }

    private static function defaultPort(?string $scheme): ?int
    {
        return match ($scheme) {
            'https' => 443,
            'http'  => 80,
            default => null,
        };
    }
}
