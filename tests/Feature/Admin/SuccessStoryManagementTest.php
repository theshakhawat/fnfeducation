<?php

namespace Tests\Feature\Admin;

use App\Models\Country;
use App\Models\Course;
use App\Models\SuccessStory;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuccessStoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    public function test_index_lists_stories(): void
    {
        SuccessStory::factory()->count(3)->create();

        $this->actingAs($this->admin)
            ->get('/admin/success-stories')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SuccessStories/Index')
                ->has('stories.data', 3));
    }

    public function test_admin_can_create_a_story_with_photos_and_video(): void
    {
        $country = Country::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/success-stories', [
                'student_name' => 'Tasnim Rahman',
                'country_id' => $country->id,
                'university' => 'University of Leeds',
                'headline' => 'A dream come true.',
                'photo' => UploadedFile::fake()->image('main.jpg'),
                'gallery' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
                'video' => UploadedFile::fake()->create('story.mp4', 2048, 'video/mp4'),
                'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'is_featured' => '1',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/success-stories');

        $story = SuccessStory::sole();
        $this->assertTrue($story->is_featured);
        $this->assertCount(2, $story->gallery);
        foreach ($story->storedFiles() as $path) {
            Storage::disk('public')->assertExists($path);
        }
        $this->assertCount(4, $story->storedFiles());
    }

    public function test_photo_is_required_and_video_link_must_be_youtube_or_vimeo(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/success-stories', [
                'student_name' => 'Test',
                'headline' => 'Hello',
                'video_url' => 'https://example.com/clip',
            ])
            ->assertSessionHasErrors(['photo', 'video_url']);

        $this->assertDatabaseCount('success_stories', 0);
    }

    public function test_gallery_is_limited(): void
    {
        $files = array_map(fn (int $i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, SuccessStory::MAX_GALLERY + 1));

        $this->actingAs($this->admin)
            ->post('/admin/success-stories', [
                'student_name' => 'Test',
                'headline' => 'Hello',
                'photo' => UploadedFile::fake()->image('main.jpg'),
                'gallery' => $files,
            ])
            ->assertSessionHasErrors('gallery');
    }

    public function test_update_removes_selected_gallery_photos_and_video(): void
    {
        $keep = UploadedFile::fake()->image('keep.jpg')->store('stories/gallery', 'public');
        $drop = UploadedFile::fake()->image('drop.jpg')->store('stories/gallery', 'public');
        $video = UploadedFile::fake()->create('v.mp4', 100, 'video/mp4')->store('stories/videos', 'public');
        $story = SuccessStory::factory()->create(['gallery' => [$keep, $drop], 'video' => $video]);

        $this->actingAs($this->admin)
            ->put("/admin/success-stories/{$story->id}", [
                'student_name' => 'Updated name',
                'headline' => $story->headline,
                'remove_gallery' => [$drop, 'stories/gallery/not-mine.jpg'],
                'gallery' => [UploadedFile::fake()->image('new.jpg')],
                'remove_video' => '1',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/success-stories');

        $story->refresh();
        $this->assertSame('Updated name', $story->student_name);
        $this->assertCount(2, $story->gallery);
        $this->assertSame($keep, $story->gallery[0]);
        $this->assertNull($story->video);
        Storage::disk('public')->assertMissing($drop);
        Storage::disk('public')->assertMissing($video);
        Storage::disk('public')->assertExists($keep);
    }

    public function test_delete_removes_story_and_files(): void
    {
        $photo = UploadedFile::fake()->image('p.jpg')->store('stories', 'public');
        $gallery = UploadedFile::fake()->image('g.jpg')->store('stories/gallery', 'public');
        $story = SuccessStory::factory()->create(['photo' => $photo, 'gallery' => [$gallery]]);

        $this->actingAs($this->admin)
            ->delete("/admin/success-stories/{$story->id}")
            ->assertRedirect('/admin/success-stories');

        $this->assertModelMissing($story);
        Storage::disk('public')->assertMissing($photo);
        Storage::disk('public')->assertMissing($gallery);
    }

    public function test_form_receives_universities_and_programs_for_linked_dropdowns(): void
    {
        $course = Course::factory()->create(['intakes' => ['January', 'September']]);

        $this->actingAs($this->admin)->get('/admin/success-stories/create')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SuccessStories/Form')
                ->where('universities.0.value', (string) $course->university_id)
                ->where('universities.0.country_id', (string) $course->university->country_id)
                ->where('courses.0.university_id', (string) $course->university_id)
                ->where('courses.0.intakes', ['January', 'September']));
    }

    public function test_selected_university_and_program_are_saved_with_their_names(): void
    {
        $course = Course::factory()->create(['title' => 'MSc Data Science']);
        $university = $course->university;

        $this->actingAs($this->admin)
            ->post('/admin/success-stories', [
                'student_name' => 'Tasnim Rahman',
                'country_id' => $university->country_id,
                'university_id' => $university->id,
                'course_id' => $course->id,
                'university' => 'Tampered name',
                'program' => 'Tampered program',
                'intake' => 'September 2025',
                'headline' => 'A dream come true.',
                'photo' => UploadedFile::fake()->image('main.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $story = SuccessStory::sole();
        $this->assertSame($university->id, $story->university_id);
        $this->assertSame($course->id, $story->course_id);
        $this->assertSame($university->name, $story->university);
        $this->assertSame('MSc Data Science', $story->program);
        $this->assertSame('September 2025', $story->intake);
    }

    public function test_university_must_match_country_and_program_must_match_university(): void
    {
        $university = University::factory()->create();
        $otherCountry = Country::factory()->create();
        $otherCourse = Course::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/success-stories', [
                'student_name' => 'Tasnim Rahman',
                'country_id' => $otherCountry->id,
                'university_id' => $university->id,
                'headline' => 'A dream come true.',
                'photo' => UploadedFile::fake()->image('main.jpg'),
            ])
            ->assertSessionHasErrors('university_id');

        $this->actingAs($this->admin)
            ->post('/admin/success-stories', [
                'student_name' => 'Tasnim Rahman',
                'country_id' => $university->country_id,
                'university_id' => $university->id,
                'course_id' => $otherCourse->id,
                'headline' => 'A dream come true.',
                'photo' => UploadedFile::fake()->image('main.jpg'),
            ])
            ->assertSessionHasErrors('course_id');

        $this->assertDatabaseCount('success_stories', 0);
    }
}
