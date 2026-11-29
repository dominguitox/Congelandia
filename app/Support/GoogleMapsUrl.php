<?php

namespace App\Support;

class GoogleMapsUrl
{
    public static function validate(mixed $value, bool $embed = false): ?string
    {
        if (! is_string($value) || ! filter_var($value = trim($value), FILTER_VALIDATE_URL)) {
            return null;
        }

        $url = parse_url($value);
        if ($url === false || strtolower($url['scheme'] ?? '') !== 'https'
            || isset($url['user']) || isset($url['pass']) || isset($url['port'])) {
            return null;
        }

        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '';
        if ($embed) {
            return $host === 'www.google.com' && $path === '/maps/embed' ? $value : null;
        }

        return ($host === 'maps.app.goo.gl' && $path !== '' && $path !== '/')
            || ($host === 'www.google.com' && ($path === '/maps' || str_starts_with($path, '/maps/')))
            ? $value : null;
    }
}
