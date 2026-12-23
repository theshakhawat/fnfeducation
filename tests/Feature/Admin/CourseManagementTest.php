<?php

namespace Tests\Feature\Admin;

use App\Enums\CourseLevel;
use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_index_filters_by_level(): void
    {
        Course::factory()->create(['level' => CourseLevel::Master]);
        Course::factory()->create(['level' => CourseLevel::Bachelor]);

        $this->actingAs($this->admin)
            ->get('/admin/courses?level=master')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Courses/Index')
                ->has('courses.data', 1)
                ->where('courses.data.0.level', 'master'));
    }

    public function test_admin_can_create_a_course(): void
    {
        $university = University::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/courses', [
                'university_id' => $university->id,
                'title' => 'MSc Data Science',
                'level' => 'master',
                'duration' => '1 year',
                'tuition_fee' => 25000,
                'currency' => 'gbp',
                'intakes' => ['January', 'September'],
                'ielts_score' => 6.5,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.courses.index'));

        $course = Course::where('slug', 'msc-data-science')->firstOrFail();
        $this->assertSame(CourseLevel::Master, $course->level);
        $this->assertSame('GBP', $course->currency);
        $this->assertSame(['January', 'September'], $course->intakes);
    }

    public function test_admin_can_update_a_course(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/courses/{$course->id}", [
                'university_id' => $course->university_id,
                'title' => 'Updated Course',
                'slug' => $course->slug,
                'level' => 'phd',
                'currency' => 'USD',
                'intakes' => [],
                'is_active' => false,
            ])
            ->assertRedirect(route('admin.courses.index'));

        $course->refresh();
        $this->assertSame('Updated Course', $course->title);
        $this->assertSame(CourseLevel::Phd, $course->level);
        $this->assertFalse($course->is_active);
    }

    public function test_validation_rejects_invalid_level_intake_and_ielts(): void
    {
        $university = University::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/courses', [
                'university_id' => $university->id,
                'title' => 'Bad course',
                'level' => 'kindergarten',
                'currency' => 'USD',
                'intakes' => ['Smarch'],
                'ielts_score' => 12,
            ])
            ->assertSessionHasErrors(['level', 'intakes.0', 'ielts_score']);
    }

    public function test_admin_can_delete_a_course(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/courses/{$course->id}")->assertRedirect(route('admin.courses.index'));

        $this->assertModelMissing($course);
    }
}
