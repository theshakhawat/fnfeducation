<?php

namespace Tests\Feature\Admin;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->create();
    }

    public function test_guests_cannot_manage_services(): void
    {
        $this->get('/admin/services')->assertRedirect(route('login'));
    }

    public function test_index_and_create_pages_render(): void
    {
        Service::factory()->count(3)->create();

        $this->actingAs($this->admin)->get('/admin/services')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Services/Index')->has('services.data', 3));

        $this->actingAs($this->admin)->get('/admin/services/create')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Services/Form')->has('icons'));
    }

    public function test_admin_can_create_a_service_with_an_image(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/services', [
                'title' => 'Visa Assistance',
                'icon' => 'stamp',
                'short_description' => 'Help with your student visa.',
                'description' => 'Full details.',
                'sort_order' => 30,
                'is_active' => '1',
                'image' => UploadedFile::fake()->image('visa.jpg'),
            ])
            ->assertRedirect(route('admin.services.index'));

        $service = Service::where('slug', 'visa-assistance')->firstOrFail();
        $this->assertSame('stamp', $service->icon);
        $this->assertSame(30, $service->sort_order);
        Storage::disk('public')->assertExists($service->image);
    }

    public function test_admin_can_update_a_service(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->admin)
            ->post("/admin/services/{$service->id}", [
                '_method' => 'put',
                'title' => 'Updated Service',
                'slug' => $service->slug,
                'icon' => 'globe',
                'short_description' => 'Updated summary.',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.services.index'));

        $service->refresh();
        $this->assertSame('Updated Service', $service->title);
        $this->assertFalse($service->is_active);
    }

    public function test_validation_rejects_unknown_icon_and_missing_fields(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/services', ['title' => '', 'icon' => 'rocket-ship', 'short_description' => ''])
            ->assertSessionHasErrors(['title', 'icon', 'short_description']);
    }

    public function test_admin_can_delete_a_service_and_its_image(): void
    {
        $image = UploadedFile::fake()->image('s.jpg')->store('services', 'public');
        $service = Service::factory()->create(['image' => $image]);

        $this->actingAs($this->admin)
            ->delete("/admin/services/{$service->id}")
            ->assertRedirect(route('admin.services.index'));

        $this->assertModelMissing($service);
        Storage::disk('public')->assertMissing($image);
    }
}
