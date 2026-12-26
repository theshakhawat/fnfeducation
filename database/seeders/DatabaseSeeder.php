<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Order matters: later seeders depend on earlier ones.
     */
    public function run(): void
    {
        $this->call([
            SiteAssetSeeder::class,
            SettingSeeder::class,
            NavItemSeeder::class,
            ServiceSeeder::class,
            UserSeeder::class,
            CountrySeeder::class,
            UniversitySeeder::class,
            CourseSeeder::class,
            EuropeSeeder::class,
            ConsultationSeeder::class,
            ContactMessageSeeder::class,
            SuccessStorySeeder::class,
            SocialLinkSeeder::class,
        ]);
    }
}
