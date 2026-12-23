<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeBannerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validBanner(array $overrides = []): array
    {
        return [
            'hero_badge_enabled' => true,
            'hero_badge' => 'Trusted by {universities} universities',
            'hero_title' => 'Study abroad with',
            'hero_highlight' => 'FNF Education',
            'hero_subtitle' => 'Free counselling for every student.',
            'hero_search_enabled' => true,
            'hero_search_title' => 'Search programs',
            'hero_search_placeholder' => 'Try "Nursing"',
            'hero_popular_enabled' => true,
            'hero_popular' => ['Nursing', ' Law ', 'nursing', ''],
            ...$overrides,
        ];
    }

    public function test_guests_cannot_edit_the_banner(): void
    {
        $this->get('/admin/home-banner')->assertRedirect(route('login'));
        $this->put('/admin/home-banner', $this->validBanner())->assertRedirect(route('login'));
    }

    public function test_edit_page_shows_the_default_banner(): void
    {
        $this->actingAs($this->admin)->get('/admin/home-banner')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/HomeBanner/Edit')
                ->where('banner.hero_title', 'Your study abroad journey')
                ->where('banner.hero_popular', ['Computer Science', 'MBA', 'Business', 'Engineering'])
                ->where('banner.hero_image_url', null)
                ->has('defaultImageUrl'));
    }

    public function test_admin_can_update_banner_text_image_and_popular_searches(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/home-banner', $this->validBanner(['hero_image' => UploadedFile::fake()->image('banner.jpg', 1600, 900)]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.home-banner.edit'));

        $hero = Setting::hero();
        $this->assertSame('Study abroad with', $hero['hero_title']);
        $this->assertSame(['Nursing', 'Law'], $hero['hero_popular']);
        Storage::disk('public')->assertExists($hero['hero_image']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('hero.hero_title', 'Study abroad with')
            ->where('hero.hero_highlight', 'FNF Education')
            ->where('hero.hero_popular', ['Nursing', 'Law'])
            ->where('hero.hero_image_url', Storage::disk('public')->url($hero['hero_image']))
            ->missing('site.hero_title'));
    }

    public function test_replacing_or_removing_the_image_deletes_the_old_upload(): void
    {
        $this->actingAs($this->admin)->put('/admin/home-banner', $this->validBanner(['hero_image' => UploadedFile::fake()->image('one.jpg')]));
        $first = Setting::values()['hero_image'];

        $this->actingAs($this->admin)->put('/admin/home-banner', $this->validBanner(['hero_image' => UploadedFile::fake()->image('two.jpg')]));
        $second = Setting::values()['hero_image'];
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->actingAs($this->admin)->put('/admin/home-banner', $this->validBanner(['remove_hero_image' => true]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($second);
        $this->assertNull(Setting::hero()['hero_image_url']);
    }

    public function test_banner_can_hide_its_badge_search_and_popular_searches(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/home-banner', $this->validBanner([
                'hero_badge_enabled' => false,
                'hero_badge' => '',
                'hero_search_enabled' => false,
                'hero_popular_enabled' => false,
                'hero_popular' => [],
            ]))
            ->assertSessionHasNoErrors();

        $hero = Setting::hero();
        $this->assertFalse($hero['hero_badge_enabled']);
        $this->assertFalse($hero['hero_search_enabled']);
        $this->assertSame([], $hero['hero_popular']);
    }

    public function test_banner_is_validated(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/home-banner', $this->validBanner([
                'hero_title' => '',
                'hero_badge' => '',
                'hero_popular' => array_map(fn (int $i): string => "Term {$i}", range(1, 9)),
                'hero_image' => UploadedFile::fake()->create('banner.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['hero_title', 'hero_badge', 'hero_popular', 'hero_image']);
    }
}
