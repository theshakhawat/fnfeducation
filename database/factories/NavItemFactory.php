<?php

namespace Database\Factories;

use App\Models\NavItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NavItem>
 */
class NavItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => ucfirst(fake()->unique()->word()),
            'url' => '/'.fake()->unique()->slug(2),
            'open_in_new_tab' => false,
            'sort_order' => fake()->numberBetween(0, 50),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
