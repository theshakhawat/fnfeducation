<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validSettings(array $overrides = []): array
    {
        return [
            'topbar_enabled' => false,
            'phone' => '01711-223344',
            'email' => 'Hello@FNF.test',
            'address' => 'Gulshan 2, Dhaka',
            'office_hours' => 'Sun – Thu, 9 AM – 6 PM',
            ...$overrides,
        ];
    }

    public function test_guests_cannot_change_settings(): void
    {
        $this->get('/admin/settings')->assertRedirect(route('login'));
        $this->put('/admin/settings', $this->validSettings())->assertRedirect(route('login'));
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_settings_page_shows_defaults_before_anything_is_saved(): void
    {
        $this->actingAs($this->admin)->get('/admin/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/Edit')
                ->where('settings.topbar_enabled', true)
                ->where('settings.topbar_note', 'A sister concern of FNF Tourism')
                ->where('settings.topbar_note_url', 'https://fnftourism.com/')
                ->where('settings.phone', config('site.phone'))
                ->missing('settings.hero_title'));
    }

    public function test_admin_can_hide_the_top_bar_and_update_contact_details(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings', $this->validSettings())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.settings.edit'));

        $settings = Setting::values();
        $this->assertFalse($settings['topbar_enabled']);
        $this->assertSame('01711223344', $settings['phone']);
        $this->assertSame('hello@fnf.test', $settings['email']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.topbar_enabled', false)
            ->where('site.phone', '01711223344')
            ->where('site.address', 'Gulshan 2, Dhaka')
            ->where('site.office_hours', 'Sun – Thu, 9 AM – 6 PM'));
    }

    public function test_admin_can_add_and_remove_more_phone_numbers(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings', $this->validSettings(['extra_phones' => ['01811-223344', '01911 223344']]))
            ->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.phone', '01711223344')
            ->where('site.extra_phones', ['01811223344', '01911223344']));

        $this->put('/admin/settings', $this->validSettings(['extra_phones' => []]))->assertSessionHasNoErrors();
        $this->assertSame([], Setting::values()['extra_phones']);
    }

    public function test_more_phone_numbers_are_validated(): void
    {
        $this->actingAs($this->admin);

        $this->put('/admin/settings', $this->validSettings(['extra_phones' => ['', '12345', '01711223344']]))
            ->assertSessionHasErrors(['extra_phones.0', 'extra_phones.1', 'extra_phones.2']);
        $this->put('/admin/settings', $this->validSettings(['extra_phones' => ['01811223344', '01811-223344']]))
            ->assertSessionHasErrors('extra_phones.1');
        $this->put('/admin/settings', $this->validSettings(['extra_phones' => array_map(fn (int $i): string => "0181122334{$i}", range(0, 5))]))
            ->assertSessionHasErrors('extra_phones');

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_contact_details_are_validated(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings', $this->validSettings(['phone' => 'call me', 'email' => 'not-an-email', 'address' => '']))
            ->assertSessionHasErrors(['phone', 'email', 'address']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_top_bar_note_can_be_changed_or_hidden(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings', $this->validSettings(['topbar_note' => '  A sister concern of FNF Travels  ']))
            ->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.topbar_note', 'A sister concern of FNF Travels'));

        $this->put('/admin/settings', $this->validSettings(['topbar_note' => '']))->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.topbar_note', ''));

        $this->put('/admin/settings', $this->validSettings(['topbar_note' => str_repeat('a', 121)]))->assertSessionHasErrors('topbar_note');
    }

    public function test_top_bar_note_link_must_be_safe(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings', $this->validSettings(['topbar_note_url' => 'https://www.fnftourism.com/tours']))
            ->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.topbar_note_url', 'https://www.fnftourism.com/tours'));

        $this->put('/admin/settings', $this->validSettings(['topbar_note_url' => '']))->assertSessionHasNoErrors();
        $this->put('/admin/settings', $this->validSettings(['topbar_note_url' => 'javascript:alert(1)']))->assertSessionHasErrors('topbar_note_url');
    }
}
