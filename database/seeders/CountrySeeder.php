<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CountrySeeder extends Seeder
{
    /**
     * @var array<string, string> country code => name
     */
    public const COUNTRIES = [
        'GB' => 'United Kingdom',
        'AU' => 'Australia',
        'CA' => 'Canada',
        'US' => 'United States',
        'NZ' => 'New Zealand',
        'IE' => 'Ireland',
        'MY' => 'Malaysia',
    ];

    public function run(): void
    {
        foreach (array_keys(self::COUNTRIES) as $index => $code) {
            $name = self::COUNTRIES[$code];

            Country::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'code' => $code,
                'cover_image' => $this->storeCover($code),
                'description' => "Study in {$name} with world-class universities, post-study work opportunities and a vibrant student life.",
                'is_active' => true,
                'is_featured' => $index < Country::MAX_FEATURED,
                'featured_order' => ($index + 1) * 10,
            ]);
        }
    }

    /**
     * Copy the bundled cover photo (resources/images/countries) into storage.
     */
    private function storeCover(string $code): ?string
    {
        $source = resource_path('images/countries/'.Str::lower($code).'.jpg');

        if (! File::exists($source)) {
            return null;
        }

        $path = 'countries/covers/'.Str::lower($code).'.jpg';
        Storage::disk('public')->put($path, File::get($source));

        return $path;
    }
}
