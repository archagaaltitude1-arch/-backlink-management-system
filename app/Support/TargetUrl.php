<?php

namespace App\Support;

class TargetUrl
{
    public const HTTPS = 'https';

    public const WWW = 'www';

    public const DOMAIN = 'domain';

    /**
     * @var list<string>
     */
    public const FORMATS = [self::HTTPS, self::WWW, self::DOMAIN];

    /**
     * @var list<string>
     */
    private const COMPOUND_SUFFIXES = [
        'co.uk', 'org.uk', 'ac.uk', 'com.au', 'net.au', 'org.au',
        'co.nz', 'com.lk', 'co.in', 'com.sg', 'com.br', 'co.za', 'com.mx',
    ];

    public static function format(string $value, string $format = self::HTTPS): string
    {
        $parts = self::parts($value);

        if ($parts === null) {
            return trim($value);
        }

        $format = in_array($format, self::FORMATS, true) ? $format : self::HTTPS;
        $host = $format === self::DOMAIN ? self::withoutWww($parts['host']) : self::withWww($parts['host']);
        $tail = $parts['path'].$parts['query'].$parts['fragment'];

        if ($format === self::HTTPS) {
            return 'https://'.$host.$parts['port'].$tail;
        }

        return $host.$tail;
    }

    public static function acceptable(string $value): bool
    {
        return self::parts($value) !== null;
    }

    /**
     * @return array{host: string, port: string, path: string, query: string, fragment: string}|null
     */
    private static function parts(string $value): ?array
    {
        $value = trim($value);

        if ($value === '' || preg_match('/\s/', $value) === 1) {
            return null;
        }

        $candidate = preg_match('#^[a-z][a-z0-9+.-]*://#i', $value) === 1 ? $value : 'https://'.$value;
        $parsed = parse_url($candidate);

        if (! is_array($parsed) || ! is_string($parsed['host'] ?? null) || $parsed['host'] === '') {
            return null;
        }

        $host = strtolower($parsed['host']);

        if (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host) !== 1) {
            return null;
        }

        $path = $parsed['path'] ?? '';

        if ($path === '/') {
            $path = '';
        }

        return [
            'host' => $host,
            'port' => isset($parsed['port']) ? ':'.$parsed['port'] : '',
            'path' => $path,
            'query' => isset($parsed['query']) ? '?'.$parsed['query'] : '',
            'fragment' => isset($parsed['fragment']) ? '#'.$parsed['fragment'] : '',
        ];
    }

    private static function withWww(string $host): string
    {
        if (str_starts_with($host, 'www.') || ! self::needsWww($host)) {
            return $host;
        }

        return 'www.'.$host;
    }

    private static function withoutWww(string $host): string
    {
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private static function needsWww(string $host): bool
    {
        if (str_starts_with($host, 'www.')) {
            return false;
        }

        foreach (self::COMPOUND_SUFFIXES as $suffix) {
            if (str_ends_with($host, '.'.$suffix)) {
                return ! str_contains(substr($host, 0, -strlen('.'.$suffix)), '.');
            }
        }

        return substr_count($host, '.') === 1;
    }
}
