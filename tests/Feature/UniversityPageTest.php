<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UniversityPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_lists_active_universities_by_ranking(): void
    {
        $country = Country::factory()->create();
        University::factory()->for($country)->create(['name' => 'Lower Ranked', 'world_ranking' => 200]);
        $top = University::factory()->for($country)->create(['name' => 'Top Ranked', 'world_ranking' => 10]);
        University::factory()->for($country)->create(['is_active' => false]);
        University::factory()->for(Country::factory()->inactive())->create();
        Course::factory()->count(2)->for($top)->create();

        $this->get('/universities')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Universities')
                ->has('universities.data', 2)
                ->where('universities.data.0.name', 'Top Ranked')
                ->where('universities.data.0.courses_count', 2)
                ->has('countries', 1)
                ->where('countries.0.universities_count', 2));
    }

    public function test_page_filters_by_country_and_search(): void
    {
        $uk = Country::factory()->create();
        University::factory()->for($uk)->create(['name' => 'University of Leeds', 'city' => 'Leeds']);
        University::factory()->for($uk)->create(['name' => 'Coventry University', 'city' => 'Coventry']);
        University::factory()->create(['name' => 'University of Toronto']);

        $this->get("/universities?country={$uk->id}")
            ->assertInertia(fn (Assert $page) => $page->has('universities.data', 2)->where('filters.country', $uk->id));

        $this->get('/universities?search=leeds')
            ->assertInertia(fn (Assert $page) => $page
                ->has('universities.data', 1)
                ->where('universities.data.0.name', 'University of Leeds'));
    }
}
