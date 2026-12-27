<?php

namespace Database\Factories;

use App\Enums\DeviceType;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visitor>
 */
class VisitorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visitor_key' => fake()->uuid(),
            'ip' => fake()->ipv4(),
            'country_code' => 'BD',
            'country' => 'Bangladesh',
            'region' => 'Dhaka Division',
            'city' => 'Dhaka',
            'isp' => 'Grameenphone',
            'device' => DeviceType::Desktop,
            'os' => 'Windows',
            'browser' => 'Chrome',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
            'referrer' => null,
            'landing_page' => '/',
            'last_page' => '/',
            'page_views' => 1,
            'located_at' => now(),
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ];
    }

    /**
     * A visitor whose location has not been found yet.
     */
    public function notLocated(): static
    {
        return $this->state(fn (array $attributes) => [
            'country_code' => null,
            'country' => null,
            'region' => null,
            'city' => null,
            'isp' => null,
            'located_at' => null,
        ]);
    }
}
