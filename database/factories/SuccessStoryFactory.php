<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\SuccessStory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuccessStory>
 */
class SuccessStoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_name' => fake()->name(),
            'country_id' => Country::factory(),
            'university' => fake()->company().' University',
            'program' => 'MSc '.fake()->words(2, true),
            'intake' => fake()->randomElement(['January', 'May', 'September']).' '.fake()->numberBetween(2023, 2026),
            'headline' => fake()->sentence(10),
            'story' => fake()->paragraphs(2, true),
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
