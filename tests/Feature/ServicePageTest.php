<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_page_lists_active_services_in_display_order(): void
    {
        Service::factory()->create(['title' => 'Second', 'sort_order' => 20]);
        Service::factory()->create(['title' => 'First', 'sort_order' => 10]);
        Service::factory()->inactive()->create(['title' => 'Hidden', 'sort_order' => 5]);

        $this->get('/services')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Services')
                ->has('services', 2)
                ->where('services.0.title', 'First')
                ->where('services.1.title', 'Second'));
    }

    public function test_home_page_shows_at_most_six_active_services(): void
    {
        Service::factory()->count(8)->create();
        Service::factory()->inactive()->create();

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('services', 6));
    }
}
