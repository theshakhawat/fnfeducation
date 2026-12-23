<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SettingSeeder extends Seeder
{
    /**
     * Store the default website settings without overwriting ones an admin already changed.
     */
    public function run(): void
    {
        foreach (Setting::defaults() as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => Setting::serialize($value)]);
        }

        Cache::forget(Setting::CACHE_KEY);
    }
}
