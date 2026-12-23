<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\SuccessStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_with_stats_and_destinations(): void
    {
        Country::factory()->count(2)->create();
        Country::factory()->inactive()->create();
        SuccessStory::factory()->create();

        $this->get('/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('About')
                ->has('destinations', 3) // two active + the story's country
                ->where('stats.stories', 1)
                ->has('stories', 1));
    }
}
