<?php

namespace App\Enums;

enum DeviceType: string
{
    case Mobile = 'mobile';
    case Desktop = 'desktop';
    case Tablet = 'tablet';

    public function label(): string
    {
        return match ($this) {
            self::Mobile => 'Mobile',
            self::Desktop => 'Desktop',
            self::Tablet => 'Tablet',
        };
    }
}
