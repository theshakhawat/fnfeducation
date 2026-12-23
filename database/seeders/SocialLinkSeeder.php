<?php

namespace Database\Seeders;

use App\Enums\SocialPlatform;
use App\Models\SocialLink;
use Illuminate\Database\Seeder;

class SocialLinkSeeder extends Seeder
{
    /**
     * Placeholder profiles — admins replace the URLs from Admin → Social Links.
     *
     * @var array<int, array{platform: SocialPlatform, url: string}>
     */
    private const LINKS = [
        ['platform' => SocialPlatform::Facebook, 'url' => 'https://www.facebook.com/fnfeducation'],
        ['platform' => SocialPlatform::Instagram, 'url' => 'https://www.instagram.com/fnfeducation'],
        ['platform' => SocialPlatform::Youtube, 'url' => 'https://www.youtube.com/@fnfeducation'],
        ['platform' => SocialPlatform::Linkedin, 'url' => 'https://www.linkedin.com/company/fnfeducation'],
    ];

    public function run(): void
    {
        foreach (self::LINKS as $index => $link) {
            SocialLink::firstOrCreate(
                ['platform' => $link['platform']],
                ['url' => $link['url'], 'sort_order' => ($index + 1) * 10, 'is_active' => true],
            );
        }
    }
}
