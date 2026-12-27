<?php

namespace Database\Seeders;

use App\Enums\ConsultationStatus;
use App\Enums\LanguageTest;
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
                ...fake()->randomElement([
                    [],
                    ['language_test' => LanguageTest::Ielts, 'language_test_score' => '6.5'],
                    ['language_test' => LanguageTest::Duolingo, 'language_test_score' => '120'],
                ]),
                'status' => fake()->randomElement(ConsultationStatus::cases()),
            ])
            ->create();
    }
}
