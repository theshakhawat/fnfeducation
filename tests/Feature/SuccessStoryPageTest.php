<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\SuccessStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuccessStoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_lists_active_stories_featured_first(): void
    {
        SuccessStory::factory()->create(['student_name' => 'Regular', 'sort_order' => 1]);
        SuccessStory::factory()->featured()->create(['student_name' => 'Featured', 'sort_order' => 99]);
        SuccessStory::factory()->inactive()->create();

        $this->get('/success-stories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuccessStories')
                ->has('stories.data', 2)
                ->where('stories.data.0.student_name', 'Featured')
                ->has('countries', 2));
    }

    public function test_page_filters_by_country(): void
    {
        $uk = Country::factory()->create();
        SuccessStory::factory()->count(2)->for($uk)->create();
        SuccessStory::factory()->create();

        $this->get("/success-stories?country={$uk->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('stories.data', 2)
                ->where('filters.country', $uk->id));
    }

    public function test_video_links_are_converted_to_embed_urls(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', SuccessStory::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', SuccessStory::embedUrl('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', SuccessStory::embedUrl('https://youtube.com/shorts/dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/123456', SuccessStory::embedUrl('https://vimeo.com/123456'));
        $this->assertNull(SuccessStory::embedUrl('https://example.com/video'));
    }

    public function test_homepage_shows_featured_stories(): void
    {
        SuccessStory::factory()->count(3)->create(['is_featured' => true]);
        SuccessStory::factory()->create(['is_featured' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('stories', 3));
    }

    public function test_story_has_its_own_page_with_related_stories(): void
    {
        $country = Country::factory()->create();
        $story = SuccessStory::factory()->for($country)->create(['student_name' => 'Tasnim Rahman']);
        SuccessStory::factory()->count(4)->create();

        $this->assertSame('tasnim-rahman', $story->slug);

        $this->get('/success-stories/tasnim-rahman')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuccessStoryShow')
                ->where('story.id', $story->id)
                ->where('story.country.name', $country->name)
                ->has('related', 3));
    }

    public function test_slugs_are_unique_and_inactive_stories_are_hidden(): void
    {
        $first = SuccessStory::factory()->create(['student_name' => 'Arif Hossain']);
        $second = SuccessStory::factory()->inactive()->create(['student_name' => 'Arif Hossain']);

        $this->assertSame('arif-hossain', $first->slug);
        $this->assertSame('arif-hossain-2', $second->slug);

        $this->get('/success-stories/arif-hossain-2')->assertNotFound();
        $this->get('/success-stories/nobody')->assertNotFound();
    }
}
