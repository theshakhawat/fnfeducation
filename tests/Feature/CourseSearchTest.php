<?php

namespace Tests\Feature;

use App\Enums\CourseLevel;
use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CourseSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_browse_active_courses_only(): void
    {
        Course::factory()->count(2)->create();
        Course::factory()->create(['is_active' => false]);
        Course::factory()->for(University::factory()->state(['is_active' => false]))->create();
        Course::factory()->for(University::factory()->for(Country::factory()->inactive()))->create();

        $this->get('/courses')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Courses/Index')->has('courses.data', 2));
    }

    public function test_courses_can_be_filtered_by_search_country_and_level(): void
    {
        $uk = Country::factory()->create();
        $ukUniversity = University::factory()->for($uk)->create(['name' => 'University of Leeds']);

        Course::factory()->for($ukUniversity)->create(['title' => 'MSc Computer Science', 'level' => CourseLevel::Master]);
        Course::factory()->for($ukUniversity)->create(['title' => 'BSc Nursing', 'level' => CourseLevel::Bachelor]);
        Course::factory()->create(['title' => 'MSc Computer Science Abroad', 'level' => CourseLevel::Master]);

        $this->get("/courses?search=Computer&country={$uk->id}&level=master")
            ->assertInertia(fn (Assert $page) => $page
                ->has('courses.data', 1)
                ->where('courses.data.0.title', 'MSc Computer Science'));

        $this->get('/courses?search=Leeds')
            ->assertInertia(fn (Assert $page) => $page->has('courses.data', 2));
    }

    public function test_courses_can_be_filtered_by_university(): void
    {
        $university = University::factory()->create();
        Course::factory()->for($university)->count(3)->create();
        Course::factory()->create();

        $this->get("/courses?university={$university->id}")
            ->assertInertia(fn (Assert $page) => $page->has('courses.data', 3));
    }
}
