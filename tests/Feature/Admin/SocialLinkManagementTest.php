<?php

namespace Tests\Feature\Admin;

use App\Enums\SocialPlatform;
use App\Models\SocialLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SocialLinkManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_guests_cannot_manage_social_links(): void
    {
        $this->get('/admin/social-links')->assertRedirect(route('login'));
        $this->post('/admin/social-links', ['platform' => 'facebook', 'url' => 'https://facebook.com/x'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('social_links', 0);
    }

    public function test_index_lists_links_in_display_order(): void
    {
        SocialLink::factory()->create(['platform' => SocialPlatform::Youtube, 'sort_order' => 20]);
        SocialLink::factory()->create(['platform' => SocialPlatform::Facebook, 'sort_order' => 10]);

        $this->actingAs($this->admin)->get('/admin/social-links')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SocialLinks/Index')
                ->has('links', 2)
                ->where('links.0.platform', 'facebook')
                ->where('nextSortOrder', 30)
                ->has('platforms', count(SocialPlatform::cases())));
    }

    public function test_admin_can_add_a_social_link(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/social-links', [
                'platform' => 'facebook',
                'url' => ' https://www.facebook.com/fnfeducation ',
                'sort_order' => 5,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.social-links.index'));

        $link = SocialLink::sole();
        $this->assertSame(SocialPlatform::Facebook, $link->platform);
        $this->assertSame('https://www.facebook.com/fnfeducation', $link->url);
        $this->assertSame(5, $link->sort_order);
        $this->assertTrue($link->is_active);
    }

    public function test_validation_rejects_unknown_platforms_and_invalid_links(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/social-links', ['platform' => 'myspace', 'url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['platform', 'url']);

        $this->actingAs($this->admin)
            ->post('/admin/social-links', ['platform' => 'facebook', 'url' => 'facebook.com/page'])
            ->assertSessionHasErrors('url');

        $this->assertDatabaseCount('social_links', 0);
    }

    public function test_admin_can_update_and_hide_a_social_link(): void
    {
        $link = SocialLink::factory()->create(['platform' => SocialPlatform::Instagram]);

        $this->actingAs($this->admin)
            ->put("/admin/social-links/{$link->id}", [
                'platform' => 'tiktok',
                'url' => 'https://www.tiktok.com/@fnfeducation',
                'sort_order' => 40,
            ])
            ->assertRedirect(route('admin.social-links.index'));

        $link->refresh();
        $this->assertSame(SocialPlatform::Tiktok, $link->platform);
        $this->assertSame('https://www.tiktok.com/@fnfeducation', $link->url);
        $this->assertFalse($link->is_active);
    }

    public function test_admin_can_delete_a_social_link(): void
    {
        $link = SocialLink::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/admin/social-links/{$link->id}")
            ->assertRedirect(route('admin.social-links.index'));

        $this->assertModelMissing($link);
    }

    public function test_website_footer_receives_only_visible_links_in_order(): void
    {
        SocialLink::factory()->create(['platform' => SocialPlatform::Youtube, 'sort_order' => 20]);
        SocialLink::factory()->create(['platform' => SocialPlatform::Facebook, 'sort_order' => 10]);
        SocialLink::factory()->inactive()->create(['platform' => SocialPlatform::Linkedin, 'sort_order' => 0]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('site.social', 2)
                ->where('site.social.0.platform', 'facebook')
                ->where('site.social.1.platform', 'youtube'));
    }
}
