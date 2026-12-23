<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_index_lists_and_filters_admins(): void
    {
        User::factory()->create(['name' => 'Karim Hasan']);
        User::factory()->inactive()->create(['name' => 'Someone Else']);

        $this->actingAs($this->admin)
            ->get('/admin/users?search=Karim')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Karim Hasan'));

        $this->actingAs($this->admin)
            ->get('/admin/users?status=inactive')
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
    }

    public function test_admin_can_create_another_admin(): void
    {
        $this->actingAs($this->admin)->get('/admin/users/create')->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Form'));

        $this->actingAs($this->admin)
            ->post('/admin/users', [
                'name' => 'New Admin',
                'email' => 'New@FNFeducation.com',
                'phone' => '01700000000',
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/users');

        $created = User::where('email', 'new@fnfeducation.com')->sole();
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('secret-password', $created->password));
    }

    public function test_create_requires_a_confirmed_password_and_unique_email(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users', [
                'name' => 'Dup',
                'email' => $this->admin->email,
                'password' => 'secret-password',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_can_update_an_admin_and_keep_or_change_the_password(): void
    {
        $other = User::factory()->create();
        $originalHash = $other->password;

        $this->actingAs($this->admin)
            ->put("/admin/users/{$other->id}", ['name' => 'Renamed', 'email' => $other->email, 'is_active' => false])
            ->assertSessionHasNoErrors();

        $other->refresh();
        $this->assertSame('Renamed', $other->name);
        $this->assertFalse($other->is_active);
        $this->assertSame($originalHash, $other->password);

        $this->actingAs($this->admin)
            ->put("/admin/users/{$other->id}", [
                'name' => 'Renamed',
                'email' => $other->email,
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-pass', $other->fresh()->password));
    }

    public function test_admin_cannot_deactivate_or_delete_themselves(): void
    {
        $this->actingAs($this->admin)
            ->put("/admin/users/{$this->admin->id}", ['name' => 'Me', 'email' => $this->admin->email, 'is_active' => false])
            ->assertSessionHasErrors('is_active');

        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_can_delete_another_admin(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/users/{$other->id}")->assertRedirect('/admin/users');

        $this->assertModelMissing($other);
    }
}
