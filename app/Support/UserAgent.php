<?php

namespace App\Support;

use App\Enums\DeviceType;

/**
 * Reads the device, operating system and browser from a user agent. The first match wins.
 */
class UserAgent
{
    private const OPERATING_SYSTEMS = [
        'Windows Phone' => '~Windows Phone~i',
        'Windows' => '~Windows~i',
        'iOS' => '~iPhone|iPad|iPod~i',
        'macOS' => '~Macintosh|Mac OS X~i',
        'Android' => '~Android~i',
        'ChromeOS' => '~CrOS~',
        'Linux' => '~Linux~i',
    ];

    private const BROWSERS = [
        'Edge' => '~Edg/|Edge/|EdgA/|EdgiOS/~',
        'Opera' => '~OPR/|Opera~',
        'Samsung Internet' => '~SamsungBrowser~',
        'UC Browser' => '~UCBrowser|UCWEB~',
        'Facebook app' => '~FBAN|FBAV~',
        'Firefox' => '~Firefox|FxiOS~',
        'Chrome' => '~Chrome|CriOS~',
        'Safari' => '~Safari~',
    ];

    public function __construct(private string $userAgent) {}

    public function device(): DeviceType
    {
        return match (true) {
            preg_match('~iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)~i', $this->userAgent) === 1 => DeviceType::Tablet,
            preg_match('~Mobi|iPhone|iPod|Android.*Mobile|Windows Phone|Opera Mini~i', $this->userAgent) === 1 => DeviceType::Mobile,
            default => DeviceType::Desktop,
        };
    }

    public function os(): ?string
    {
        return $this->firstMatch(self::OPERATING_SYSTEMS);
    }

    public function browser(): ?string
    {
        return $this->firstMatch(self::BROWSERS);
    }

    /**
     * @param  array<string, string>  $patterns
     */
    private function firstMatch(array $patterns): ?string
    {
        return array_find_key($patterns, fn (string $pattern): bool => preg_match($pattern, $this->userAgent) === 1);
    }
}
