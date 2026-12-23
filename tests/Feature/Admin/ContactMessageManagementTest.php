<?php

namespace Tests\Feature\Admin;

use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactMessageManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_guests_cannot_see_messages(): void
    {
        $message = ContactMessage::factory()->create();

        $this->get('/admin/messages')->assertRedirect(route('login'));
        $this->get("/admin/messages/{$message->id}")->assertRedirect(route('login'));
        $this->delete("/admin/messages/{$message->id}")->assertRedirect(route('login'));
        $this->assertModelExists($message);
    }

    public function test_inbox_lists_searches_and_filters_messages(): void
    {
        ContactMessage::factory()->create(['name' => 'Karim', 'subject' => 'Visa help']);
        ContactMessage::factory()->read()->create(['name' => 'Salma', 'subject' => 'Scholarships']);

        $this->actingAs($this->admin)->get('/admin/messages')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Messages/Index')->has('messages.data', 2));

        $this->actingAs($this->admin)->get('/admin/messages?status=unread')
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.name', 'Karim'));

        $this->actingAs($this->admin)->get('/admin/messages?search=scholar')
            ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.name', 'Salma'));
    }

    public function test_sidebar_shows_the_unread_message_count(): void
    {
        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->read()->create();

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page->where('admin.unreadMessages', 2));
    }

    public function test_viewing_a_message_marks_it_and_its_notification_read(): void
    {
        $message = ContactMessage::factory()->create();
        $other = ContactMessage::factory()->create();
        $this->admin->notify(new NewContactMessage($message));
        $this->admin->notify(new NewContactMessage($other));

        $this->actingAs($this->admin)->get("/admin/messages/{$message->id}")
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Messages/Show')->where('message.id', $message->id));

        $this->assertNotNull($message->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
    }

    public function test_admin_can_mark_a_message_unread(): void
    {
        $message = ContactMessage::factory()->read()->create();

        $this->actingAs($this->admin)->patch("/admin/messages/{$message->id}/unread")->assertRedirect('/admin/messages');

        $this->assertNull($message->fresh()->read_at);
    }

    public function test_admin_can_delete_a_message(): void
    {
        $message = ContactMessage::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/messages/{$message->id}")
            ->assertRedirect('/admin/messages')
            ->assertSessionHas('success');

        $this->assertModelMissing($message);
    }
}
