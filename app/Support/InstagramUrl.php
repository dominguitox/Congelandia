<?php

namespace App\Support;

class InstagramUrl
{
    public static function label(string $url): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return preg_match('/^[a-zA-Z0-9_](?:[a-zA-Z0-9_.]{0,28}[a-zA-Z0-9_])?$/D', $path)
            ? '@'.$path
            : 'Instagram';
    }

    public static function from(mixed $value): ?string
    {
        if (! is_string($value) || ($value = trim($value)) === '') {
            return null;
        }

        if (preg_match('/^@?([a-zA-Z0-9_](?:[a-zA-Z0-9_.]{0,28}[a-zA-Z0-9_])?)$/D', $value, $matches)) {
            return 'https://www.instagram.com/'.$matches[1].'/';
        }

        if (! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $url = parse_url($value);
        if ($url === false
            || ! in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)
            || ! in_array(strtolower($url['host'] ?? ''), ['instagram.com', 'www.instagram.com'], true)
            || isset($url['user']) || isset($url['pass']) || isset($url['port'])
            || ! preg_match('~^/(?!/)(?:[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*/?)+$~D', $url['path'] ?? '')) {
            return null;
        }

        return 'https://www.instagram.com/'.trim($url['path'], '/').'/';
    }
}
