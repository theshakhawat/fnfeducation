<?php

namespace App\Support;

/**
 * Names the website a visitor came from, e.g. "Google" for www.google.com.bd.
 */
class ReferrerSource
{
    public const DIRECT = 'Direct';

    /**
     * Patterns match whole domains and their subdomains, so "reddit.com" is not "t.co".
     */
    private const SOURCES = [
        'Google' => 'google\.(com|[a-z]{2}|com?\.[a-z]{2})',
        'Facebook' => 'facebook\.com|fb\.[a-z]+|m\.me',
        'Instagram' => 'instagram\.com',
        'YouTube' => 'youtube\.com|youtu\.be',
        'Bing' => 'bing\.com',
        'LinkedIn' => 'linkedin\.com|lnkd\.in',
        'X' => 'twitter\.com|x\.com|t\.co',
    ];

    public static function name(?string $referrer): string
    {
        $host = self::host($referrer);

        if ($host === null) {
            return self::DIRECT;
        }

        return array_find_key(self::SOURCES, fn (string $domains): bool => preg_match("~(^|\.)({$domains})$~", $host) === 1) ?? $host;
    }

    /**
     * The host of a web address in lowercase and without "www.".
     */
    public static function host(?string $url): ?string
    {
        $host = parse_url((string) $url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? preg_replace('~^www\.~', '', mb_strtolower($host)) : null;
    }

    /**
     * The address when it is safe to use as a link (http or https), otherwise null.
     */
    public static function link(?string $url): ?string
    {
        return preg_match('~^https?://~i', (string) $url) === 1 ? $url : null;
    }
}
