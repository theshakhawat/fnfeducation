<?php

namespace App\Enums;

enum SocialPlatform: string
{
    case Facebook = 'facebook';
    case Instagram = 'instagram';
    case Youtube = 'youtube';
    case Linkedin = 'linkedin';
    case X = 'x';
    case Tiktok = 'tiktok';
    case Whatsapp = 'whatsapp';
    case Telegram = 'telegram';

    public function label(): string
    {
        return match ($this) {
            self::Facebook => 'Facebook',
            self::Instagram => 'Instagram',
            self::Youtube => 'YouTube',
            self::Linkedin => 'LinkedIn',
            self::X => 'X (Twitter)',
            self::Tiktok => 'TikTok',
            self::Whatsapp => 'WhatsApp',
            self::Telegram => 'Telegram',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
