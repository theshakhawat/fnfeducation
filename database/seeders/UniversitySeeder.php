<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\University;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UniversitySeeder extends Seeder
{
    /**
     * @var array<string, array<int, array{0: string, 1: string, 2: int}>> country code => [name, city, world ranking]
     */
    public const UNIVERSITIES = [
        'GB' => [
            ['University of Manchester', 'Manchester', 34],
            ['University of Leeds', 'Leeds', 82],
            ['Coventry University', 'Coventry', 532],
        ],
        'AU' => [
            ['University of Melbourne', 'Melbourne', 13],
            ['Monash University', 'Melbourne', 37],
            ['Deakin University', 'Geelong', 197],
        ],
        'CA' => [
            ['University of Toronto', 'Toronto', 25],
            ['University of Waterloo', 'Waterloo', 115],
        ],
        'US' => [
            ['Arizona State University', 'Tempe', 200],
            ['University of Arizona', 'Tucson', 243],
        ],
        'NZ' => [
            ['University of Auckland', 'Auckland', 65],
        ],
        'IE' => [
            ['University College Dublin', 'Dublin', 126],
        ],
        'MY' => [
            ['Taylor\'s University', 'Subang Jaya', 251],
        ],
    ];

    public function run(): void
    {
        $countries = Country::pluck('id', 'code');

        foreach (self::UNIVERSITIES as $code => $universities) {
            if (! isset($countries[$code])) {
                continue;
            }

            foreach ($universities as [$name, $city, $ranking]) {
                $slug = Str::slug($name);

                $university = University::firstOrCreate(['slug' => $slug], [
                    'country_id' => $countries[$code],
                    'name' => $name,
                    'city' => $city,
                    'world_ranking' => $ranking,
                    'website' => 'https://www.'.Str::slug($name, '').'.edu',
                    'description' => "{$name} is a leading university in {$city}, welcoming international students from around the world.",
                    'is_active' => true,
                ]);

                if (! $university->cover_image && ($cover = $this->storeCover($slug))) {
                    $university->update(['cover_image' => $cover]);
                }
            }
        }

        $this->featureTopRanked();
    }

    /**
     * On a fresh install, show the best-ranked universities on the homepage.
     */
    private function featureTopRanked(): void
    {
        if (University::where('is_featured', true)->exists()) {
            return;
        }

        University::active()
            ->orderByRaw('world_ranking is null, world_ranking asc')
            ->limit(University::MAX_FEATURED)
            ->get()
            ->each(fn (University $university, int $index) => $university->update(['is_featured' => true, 'featured_order' => ($index + 1) * 10]));
    }

    /**
     * Copy the bundled campus photo (resources/images/universities/{slug}.jpg) into storage.
     */
    private function storeCover(string $slug): ?string
    {
        $source = resource_path("images/universities/{$slug}.jpg");

        if (! File::exists($source)) {
            return null;
        }

        $path = "universities/{$slug}.jpg";
        Storage::disk('public')->put($path, File::get($source));

        return $path;
    }
}
