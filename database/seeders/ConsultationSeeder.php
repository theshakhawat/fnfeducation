<?php

namespace Database\Seeders;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\Country;
use Illuminate\Database\Seeder;

class ConsultationSeeder extends Seeder
{
    public function run(): void
    {
        $countryIds = Country::pluck('id');

        if ($countryIds->isEmpty()) {
            return;
        }

        Consultation::factory()
            ->count(12)
            ->state(fn () => [
                'country_id' => $countryIds->random(),
                'status' => fake()->randomElement(ConsultationStatus::cases()),
            ])
            ->create();
    }
}
