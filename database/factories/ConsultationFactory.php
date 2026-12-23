<?php

namespace Database\Factories;

use App\Enums\ConsultationStatus;
use App\Enums\CourseLevel;
use App\Models\Consultation;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hasIelts = fake()->boolean();

        return [
            'full_name' => fake()->name(),
            'phone' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'email' => fake()->optional()->safeEmail(),
            'country_id' => Country::factory(),
            'study_level' => fake()->randomElement([CourseLevel::Bachelor, CourseLevel::Master]),
            'last_education' => fake()->randomElement(Consultation::EDUCATION_LEVELS),
            'result' => 'GPA '.fake()->randomFloat(2, 3, 5),
            'has_ielts' => $hasIelts,
            'ielts_score' => $hasIelts ? fake()->randomElement([5.5, 6.0, 6.5, 7.0]) : null,
            'preferred_date' => fake()->dateTimeBetween('+1 day', '+3 weeks')->format('Y-m-d'),
            'preferred_time' => fake()->randomElement(['10:30', '12:00', '15:00', '17:30']),
            'status' => ConsultationStatus::Pending,
        ];
    }
}
