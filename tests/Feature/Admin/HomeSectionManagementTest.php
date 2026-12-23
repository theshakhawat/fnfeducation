<?php

namespace Tests\Feature\Admin;

use App\Models\Country;
use App\Models\Service;
use App\Models\Setting;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HomeSectionManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    /**
     * All sections as the admin form sends them, with optional changes.
     *
     * @param  array<string, array<string, mixed>>  $changes
     * @return array<string, array<string, mixed>>
     */
    private function sections(array $changes = []): array
    {
        $sections = collect(Setting::homeSections())
            ->map(fn (array $section): array => array_diff_key($section, array_flip(['label', 'max_limit'])))
            ->all();

        return array_replace_recursive($sections, $changes);
    }

    public function test_guests_cannot_change_homepage_sections(): void
    {
        $this->get('/admin/home-sections')->assertRedirect(route('login'));
        $this->put('/admin/home-sections', ['sections' => $this->sections()])->assertRedirect(route('login'));
    }

    public function test_edit_page_lists_every_section_with_featured_counts(): void
    {
        Country::factory()->count(2)->create(['is_featured' => true]);

        $this->actingAs($this->admin)->get('/admin/home-sections')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/HomeSections/Edit')
                ->has('sections', count(Setting::HOME_SECTIONS))
                ->where('sections.services.limit', 6)
                ->where('featured.destinations.count', 2)
                ->where('featured.universities.max', University::MAX_FEATURED));
    }

    public function test_admin_can_hide_sections_and_change_headings_and_counts(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/home-sections', ['sections' => $this->sections([
                'services' => ['enabled' => true, 'title' => 'What we do', 'eyebrow' => '', 'limit' => 3, 'label' => 'ignored'],
                'destinations' => ['enabled' => false],
                'cta' => ['enabled' => false],
            ])])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.home-sections.edit'));

        $sections = Setting::homeSections();
        $this->assertSame('What we do', $sections['services']['title']);
        $this->assertNull($sections['services']['eyebrow']);
        $this->assertSame(3, $sections['services']['limit']);
        $this->assertSame('Services', $sections['services']['label']);
        $this->assertFalse($sections['destinations']['enabled']);
        $this->assertFalse($sections['cta']['enabled']);
        $this->assertTrue($sections['stories']['enabled']);
    }

    public function test_hidden_sections_send_no_items_and_counts_limit_items(): void
    {
        Service::factory()->count(5)->create();
        Country::factory()->create(['is_featured' => true]);

        Setting::saveMany(['home_sections' => [
            'services' => ['limit' => 2],
            'destinations' => ['enabled' => false],
        ]]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('services', 2)
            ->has('destinations', 0)
            ->where('sections.destinations.enabled', false)
            ->where('sections.journey.enabled', true));
    }

    /**
     * @return array<string, array{0: array<string, array<string, mixed>>, 1: string}>
     */
    public static function invalidSections(): array
    {
        return [
            'missing title on a shown section' => [['services' => ['title' => '']], 'sections.services.title'],
            'count too high' => [['services' => ['limit' => 50]], 'sections.services.limit'],
            'count too low' => [['services' => ['limit' => 0]], 'sections.services.limit'],
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $changes
     */
    #[DataProvider('invalidSections')]
    public function test_sections_are_validated(array $changes, string $field): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/home-sections', ['sections' => $this->sections($changes)])
            ->assertSessionHasErrors($field);
    }

    public function test_a_hidden_section_does_not_need_a_title(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/home-sections', ['sections' => $this->sections(['courses' => ['enabled' => false, 'title' => '']])])
            ->assertSessionHasNoErrors();
    }
}
