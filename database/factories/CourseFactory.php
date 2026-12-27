<?php

namespace Database\Factories;

use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\University;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement(['MSc', 'BSc', 'MBA', 'BA', 'MA']).' '.fake()->unique()->jobTitle();

        return [
            'university_id' => University::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'level' => fake()->randomElement(CourseLevel::cases()),
            'duration' => fake()->randomElement(['1 year', '2 years', '3 years', '4 years']),
            'tuition_fee' => fake()->numberBetween(8000, 45000),
            'currency' => fake()->randomElement(['USD', 'GBP', 'CAD', 'AUD', 'EUR']),
            'intakes' => fake()->randomElements(['January', 'May', 'September'], 2),
            'language_tests' => [['test' => 'ielts', 'name' => null, 'score' => fake()->randomElement(['5.5', '6.0', '6.5', '7.0'])]],
            'description' => fake()->paragraph(),
            'is_active' => true,
        ];
    }
}
