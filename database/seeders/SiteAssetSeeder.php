<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Copies the bundled branding and website images from resources/images/site
 * into storage (public disk, "site" folder) so they are served from /storage.
 */
class SiteAssetSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    public const FILES = ['logo.png', 'favicon.png', 'favicon.ico', 'apple-touch-icon.png', 'campus.jpg', 'students.jpg', 'graduates.jpg'];

    public function run(): void
    {
        foreach (self::FILES as $file) {
            Storage::disk('public')->put("site/{$file}", File::get(resource_path("images/site/{$file}")));
        }
    }
}
