<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_with_active_catalog_data(): void
    {
        $country = Country::factory()->create(['is_featured' => true]);
        $university = University::factory()->for($country)->create(['is_featured' => true]);
        Course::factory()->for($university)->count(2)->create(['is_featured' => true]);

        Country::factory()->inactive()->create();
        Course::factory()->for($university)->create(['is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('stats.countries', 1)
                ->where('stats.courses', 2)
                ->has('destinations', 1)
                ->where('destinations.0.universities_count', 1)
                ->has('universities', 1)
                ->has('courses', 2)
                ->has('searchOptions.levels', 5)
                ->has('site.assets.logo')
                ->has('site.phone'));
    }
}
