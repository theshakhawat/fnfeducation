<?php

namespace Tests\Feature\Admin;

use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UniversityManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    public function test_index_filters_by_country(): void
    {
        $uk = Country::factory()->create();
        University::factory()->for($uk)->count(2)->create();
        University::factory()->create();

        $this->actingAs($this->admin)
            ->get("/admin/universities?country={$uk->id}")
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Universities/Index')->has('universities.data', 2));
    }

    public function test_admin_can_create_a_university(): void
    {
        $country = Country::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/universities', [
                'country_id' => $country->id,
                'name' => 'University of Leeds',
                'city' => 'Leeds',
                'world_ranking' => 82,
                'website' => 'https://www.leeds.ac.uk',
                'is_active' => '1',
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('admin.universities.index'));

        $university = University::where('slug', 'university-of-leeds')->firstOrFail();
        $this->assertTrue($university->country->is($country));
        Storage::disk('public')->assertExists($university->logo);
    }

    public function test_admin_can_update_a_university(): void
    {
        $university = University::factory()->create();

        $this->actingAs($this->admin)
            ->put("/admin/universities/{$university->id}", [
                'country_id' => $university->country_id,
                'name' => 'Renamed University',
                'slug' => $university->slug,
                'is_active' => false,
            ])
            ->assertRedirect(route('admin.universities.index'));

        $this->assertSame('Renamed University', $university->fresh()->name);
    }

    public function test_validation_requires_existing_country_and_valid_url(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/universities', ['name' => 'Test', 'country_id' => 999, 'website' => 'not-a-url'])
            ->assertSessionHasErrors(['country_id', 'website']);
    }

    public function test_university_with_courses_cannot_be_deleted(): void
    {
        $university = University::factory()->has(Course::factory())->create();

        $this->actingAs($this->admin)->delete("/admin/universities/{$university->id}")->assertSessionHas('error');

        $this->assertModelExists($university);
    }

    public function test_admin_can_delete_a_university_without_courses(): void
    {
        $university = University::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/universities/{$university->id}")->assertRedirect(route('admin.universities.index'));

        $this->assertModelMissing($university);
    }
}
