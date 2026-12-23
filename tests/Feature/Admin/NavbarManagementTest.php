<?php

namespace Tests\Feature\Admin;

use App\Models\NavItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NavbarManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_guests_cannot_manage_the_navbar(): void
    {
        $this->get('/admin/navbar')->assertRedirect(route('login'));
        $this->post('/admin/navbar', ['label' => 'Blog', 'url' => '/blog'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('nav_items', 0);
    }

    public function test_index_lists_menu_links_in_order_with_page_choices_and_button(): void
    {
        NavItem::factory()->create(['label' => 'Second', 'sort_order' => 20]);
        NavItem::factory()->create(['label' => 'First', 'sort_order' => 10]);

        $this->actingAs($this->admin)->get('/admin/navbar')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Navbar/Index')
                ->where('items.0.label', 'First')
                ->where('nextSortOrder', 30)
                ->has('pages', count(NavItem::PAGES))
                ->where('button.header_button_label', 'Book a free consultation'));
    }

    public function test_admin_can_add_update_and_delete_a_menu_link(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/navbar', ['label' => ' Blog ', 'url' => 'https://blog.example.com', 'open_in_new_tab' => true, 'sort_order' => 60, 'is_active' => true])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.navbar.index'));

        $item = NavItem::sole();
        $this->assertSame('Blog', $item->label);
        $this->assertTrue($item->open_in_new_tab);

        $this->actingAs($this->admin)
            ->put("/admin/navbar/{$item->id}", ['label' => 'Contact', 'url' => '/about#contact', 'sort_order' => 5])
            ->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('/about#contact', $item->url);
        $this->assertFalse($item->is_active);
        $this->assertFalse($item->open_in_new_tab);

        $this->actingAs($this->admin)->delete("/admin/navbar/{$item->id}")->assertRedirect(route('admin.navbar.index'));
        $this->assertModelMissing($item);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeLinks(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'protocol relative' => ['//evil.example.com'],
            'no slash' => ['about'],
            'ftp' => ['ftp://files.example.com'],
        ];
    }

    #[DataProvider('unsafeLinks')]
    public function test_unsafe_links_are_rejected(string $url): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/navbar', ['label' => 'Bad', 'url' => $url])
            ->assertSessionHasErrors('url');

        $this->assertDatabaseCount('nav_items', 0);
    }

    public function test_admin_can_change_or_hide_the_header_button(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/navbar/button', ['header_button_enabled' => false, 'header_button_label' => 'Call us', 'header_button_url' => '/about'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.navbar.index'));

        $this->assertFalse(Setting::values()['header_button_enabled']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.header_button_enabled', false)
            ->where('site.header_button_label', 'Call us'));

        $this->actingAs($this->admin)
            ->put('/admin/navbar/button', ['header_button_enabled' => true, 'header_button_label' => '', 'header_button_url' => 'javascript:void(0)'])
            ->assertSessionHasErrors(['header_button_label', 'header_button_url']);
    }

    public function test_website_receives_only_visible_menu_links_in_order(): void
    {
        NavItem::factory()->create(['label' => 'Later', 'sort_order' => 20]);
        NavItem::factory()->create(['label' => 'Sooner', 'sort_order' => 10]);
        NavItem::factory()->inactive()->create(['label' => 'Hidden', 'sort_order' => 0]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('site.navigation', 2)
            ->where('site.navigation.0.label', 'Sooner')
            ->where('site.navigation.1.label', 'Later'));
    }
}
