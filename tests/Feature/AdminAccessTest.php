<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'visitors' => ['/admin/visitors'],
            'admins' => ['/admin/users'],
            'countries' => ['/admin/countries'],
            'universities' => ['/admin/universities'],
            'courses' => ['/admin/courses'],
            'services' => ['/admin/services'],
            'social links' => ['/admin/social-links'],
            'navbar' => ['/admin/navbar'],
            'home banner' => ['/admin/home-banner'],
            'home sections' => ['/admin/home-sections'],
            'page blocks' => ['/admin/page-blocks'],
            'messages' => ['/admin/messages'],
            'notifications' => ['/admin/notifications'],
            'mail settings' => ['/admin/mail-settings'],
            'general settings' => ['/admin/general-settings'],
            'site settings' => ['/admin/settings'],
            'success-stories' => ['/admin/success-stories'],
            'consultations' => ['/admin/consultations'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_sent_to_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    #[DataProvider('adminPages')]
    public function test_admins_can_open_every_page(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertOk();
    }

    public function test_deactivated_admin_is_logged_out(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get('/admin')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_signed_in_admin_visiting_login_goes_to_the_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_public_sign_up_and_user_panel_no_longer_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.com'])->assertNotFound();
        $this->get('/dashboard')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/admin/applications')->assertNotFound();
    }
}
