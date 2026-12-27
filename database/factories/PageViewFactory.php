<?php

namespace Database\Factories;

use App\Models\PageView;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageView>
 */
class PageViewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_id' => Visitor::factory(),
            'path' => fake()->randomElement(['/', '/courses', '/universities', '/about', '/contact']),
            'viewed_at' => now(),
        ];
    }
}
