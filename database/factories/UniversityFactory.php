<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\University;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<University>
 */
class UniversityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'University of '.fake()->unique()->city();

        return [
            'country_id' => Country::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'city' => fake()->city(),
            'world_ranking' => fake()->numberBetween(1, 1000),
            'website' => fake()->url(),
            'description' => fake()->paragraph(),
            'is_active' => true,
        ];
    }
}
