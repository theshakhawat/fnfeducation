<?php

namespace Tests\Feature\Admin;

use App\Models\Country;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CountryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    public function test_index_and_create_pages_render(): void
    {
        Country::factory()->count(3)->create();

        $this->actingAs($this->admin)->get('/admin/countries')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Countries/Index')->has('countries.data', 3));

        $this->actingAs($this->admin)->get('/admin/countries/create')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Countries/Form')->where('country', null));
    }

    public function test_admin_can_create_a_country_with_images_and_generated_slug(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/countries', [
                'name' => 'United Kingdom',
                'code' => 'gb',
                'description' => 'Study in the UK.',
                'is_active' => '1',
                'flag' => UploadedFile::fake()->image('flag.png', 60, 40),
                'cover_image' => UploadedFile::fake()->image('cover.jpg', 1200, 600),
            ])
            ->assertRedirect(route('admin.countries.index'))
            ->assertSessionHas('success');

        $country = Country::where('slug', 'united-kingdom')->firstOrFail();
        $this->assertSame('GB', $country->code);
        $this->assertTrue($country->is_active);
        Storage::disk('public')->assertExists($country->flag);
        Storage::disk('public')->assertExists($country->cover_image);
    }

    public function test_updating_replaces_the_old_image_via_method_spoofing(): void
    {
        $oldFlag = UploadedFile::fake()->image('old.png')->store('countries/flags', 'public');
        $country = Country::factory()->create(['flag' => $oldFlag]);

        $this->actingAs($this->admin)
            ->post("/admin/countries/{$country->id}", [
                '_method' => 'put',
                'name' => 'Canada',
                'slug' => $country->slug,
                'is_active' => '0',
                'flag' => UploadedFile::fake()->image('new.png'),
            ])
            ->assertRedirect(route('admin.countries.index'));

        $country->refresh();
        $this->assertSame('Canada', $country->name);
        $this->assertFalse($country->is_active);
        Storage::disk('public')->assertMissing($oldFlag);
        Storage::disk('public')->assertExists($country->flag);
    }

    public function test_validation_rejects_bad_input(): void
    {
        $existing = Country::factory()->create(['slug' => 'canada']);

        $this->actingAs($this->admin)
            ->post('/admin/countries', [
                'name' => 'Canada',
                'flag' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['slug', 'flag']);

        $this->assertSame(1, Country::count());
        $this->assertModelExists($existing);
    }

    public function test_country_with_universities_cannot_be_deleted(): void
    {
        $country = Country::factory()->has(University::factory())->create();

        $this->actingAs($this->admin)
            ->delete("/admin/countries/{$country->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($country);
    }

    public function test_admin_can_delete_an_empty_country_and_its_images(): void
    {
        $flag = UploadedFile::fake()->image('flag.png')->store('countries/flags', 'public');
        $country = Country::factory()->create(['flag' => $flag]);

        $this->actingAs($this->admin)
            ->delete("/admin/countries/{$country->id}")
            ->assertRedirect(route('admin.countries.index'));

        $this->assertModelMissing($country);
        Storage::disk('public')->assertMissing($flag);
    }
}
