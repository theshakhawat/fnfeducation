<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GeneralSettingManagementTest extends TestCase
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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'site_name' => 'Global Study Hub',
            'site_tagline' => 'Your path abroad',
            'logo_show_name' => true,
            'title_separator' => '–',
            'meta_description' => 'Study abroad advice for Bangladeshi students.',
            'meta_keywords' => ' study abroad ,visa,, scholarships, visa ',
            'google_analytics_id' => 'g-ab12cd34ef',
            ...$overrides,
        ];
    }

    public function test_guests_cannot_manage_general_settings(): void
    {
        $this->get('/admin/general-settings')->assertRedirect(route('login'));
        $this->put('/admin/general-settings', $this->validPayload())->assertRedirect(route('login'));
    }

    public function test_edit_page_shows_defaults_with_bundled_images(): void
    {
        $this->actingAs($this->admin)->get('/admin/general-settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/GeneralSettings/Edit')
                ->where('settings.site_name', 'FNF Education')
                ->where('settings.logo', null)
                ->where('settings.logo_url', Storage::disk('public')->url('site/logo.png'))
                ->where('settings.favicon_url', Storage::disk('public')->url('site/favicon.png'))
                ->has('separators'));
    }

    public function test_admin_can_update_branding_and_seo(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/general-settings', $this->validPayload())
            ->assertRedirect('/admin/general-settings')
            ->assertSessionHas('success');

        $general = Setting::general();
        $this->assertSame('Global Study Hub', $general['site_name']);
        $this->assertSame('–', $general['title_separator']);
        $this->assertSame('study abroad, visa, scholarships', $general['meta_keywords']);
        $this->assertSame('G-AB12CD34EF', $general['google_analytics_id']);
    }

    public function test_every_page_gets_the_new_branding(): void
    {
        Setting::saveMany($this->validPayload(['logo_show_name' => false, 'meta_keywords' => 'study abroad, visa', 'google_analytics_id' => 'G-AB12CD34EF']));

        $this->get('/about')
            ->assertSee('<meta name="application-name" content="Global Study Hub">', false)
            ->assertSee('<meta name="title-separator" content="–">', false)
            ->assertSee('content="Study abroad advice for Bangladeshi students."', false)
            ->assertSee('<meta name="keywords" content="study abroad, visa">', false)
            ->assertSee('<meta property="og:site_name" content="Global Study Hub">', false)
            ->assertDontSee('googletagmanager')
            ->assertInertia(fn (Assert $page) => $page
                ->where('appName', 'Global Study Hub')
                ->where('site.general.site_name', 'Global Study Hub')
                ->where('site.general.logo_show_name', false)
                ->missing('site.general.google_analytics_id')
                ->missing('site.site_name'));
    }

    public function test_analytics_code_is_added_on_the_live_site_only(): void
    {
        Setting::saveMany(['google_analytics_id' => 'G-AB12CD34EF']);
        $this->app['env'] = 'production';

        $this->get('/')->assertSee('googletagmanager.com/gtag/js?id=G-AB12CD34EF', false);
    }

    public function test_admin_can_upload_logo_favicon_and_share_image(): void
    {
        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload([
            'logo' => UploadedFile::fake()->image('logo.png', 400, 120),
            'favicon' => UploadedFile::fake()->image('favicon.png', 64, 64),
            'og_image' => UploadedFile::fake()->image('share.jpg', 1200, 630),
        ]))->assertSessionHasNoErrors();

        $general = Setting::general();
        foreach (['logo', 'favicon', 'og_image'] as $key) {
            $this->assertStringStartsWith('branding/', $general[$key]);
            Storage::disk('public')->assertExists($general[$key]);
        }

        $this->get('/')
            ->assertSee('<link rel="icon" href="'.Storage::disk('public')->url($general['favicon']).'">', false)
            ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url($general['og_image']).'">', false)
            ->assertInertia(fn (Assert $page) => $page->where('site.assets.logo', Storage::disk('public')->url($general['logo'])));
    }

    public function test_an_ico_favicon_is_accepted(): void
    {
        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload([
            'favicon' => UploadedFile::fake()->createWithContent('favicon.ico', base64_decode('AAABAAEAEBAAAAEAIABoBAAAFgAAACgAAAAQAAAAIAAAAAEAIAAAAAAAAAQAAAAAAAAAAAAAAAAAAAAAAAA=')),
        ]))->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.ico', Setting::general()['favicon']);
    }

    public function test_replacing_or_resetting_an_image_deletes_the_old_upload_but_not_the_default(): void
    {
        Storage::disk('public')->put('site/logo.png', 'bundled');

        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload(['logo' => UploadedFile::fake()->image('a.png', 200, 200)]));
        $first = Setting::general()['logo'];

        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload(['logo' => UploadedFile::fake()->image('b.png', 200, 200)]));
        $second = Setting::general()['logo'];
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload(['remove_logo' => true]))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($second);
        Storage::disk('public')->assertExists('site/logo.png');
        $this->assertNull(Setting::general()['logo']);
        $this->assertSame(Storage::disk('public')->url('site/logo.png'), Setting::general()['logo_url']);
    }

    public function test_saving_without_files_keeps_the_uploaded_images(): void
    {
        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload(['favicon' => UploadedFile::fake()->image('f.png', 64, 64)]));
        $favicon = Setting::general()['favicon'];

        $this->actingAs($this->admin)->put('/admin/general-settings', $this->validPayload(['site_name' => 'Renamed']));

        $this->assertSame($favicon, Setting::general()['favicon']);
        Storage::disk('public')->assertExists($favicon);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidSettings(): array
    {
        return [
            'missing name' => [['site_name' => ''], 'site_name'],
            'name too long' => [['site_name' => str_repeat('a', 61)], 'site_name'],
            'unknown separator' => [['title_separator' => '>>'], 'title_separator'],
            'description too long' => [['meta_description' => str_repeat('a', 301)], 'meta_description'],
            'old analytics id' => [['google_analytics_id' => 'UA-12345-1'], 'google_analytics_id'],
            'svg logo' => [['logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')], 'logo'],
            'pdf favicon' => [['favicon' => UploadedFile::fake()->create('icon.pdf', 5, 'application/pdf')], 'favicon'],
            'tiny share image' => [['og_image' => UploadedFile::fake()->image('s.jpg', 50, 50)], 'og_image'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidSettings')]
    public function test_general_settings_are_validated(array $overrides, string $field): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/general-settings', $this->validPayload($overrides))
            ->assertSessionHasErrors($field);
    }

    public function test_emails_use_the_website_name(): void
    {
        Setting::saveMany(['site_name' => 'Global Study Hub']);
        $this->app->forgetInstance('mail.manager');

        $this->app->make('mail.manager');

        $this->assertSame('Global Study Hub', config('app.name'));
    }
}
