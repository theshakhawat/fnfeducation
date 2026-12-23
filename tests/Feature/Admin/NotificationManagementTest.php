<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\NewConsultationBooked;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    private function notifyAboutMessage(?User $admin = null): DatabaseNotification
    {
        $admin ??= $this->admin;
        $admin->notify(new NewContactMessage(ContactMessage::factory()->create()));

        return $admin->notifications()->latest()->first();
    }

    private function notifyAboutBooking(): DatabaseNotification
    {
        $this->admin->notify(new NewConsultationBooked(Consultation::factory()->create()));

        return $this->admin->notifications()->where('data->type', 'consultation')->latest()->first();
    }

    public function test_guests_cannot_manage_notifications(): void
    {
        $notification = $this->notifyAboutMessage();

        $this->get('/admin/notifications')->assertRedirect(route('login'));
        $this->post('/admin/notifications/read-all')->assertRedirect(route('login'));
        $this->delete('/admin/notifications')->assertRedirect(route('login'));
        $this->delete("/admin/notifications/{$notification->id}")->assertRedirect(route('login'));
        $this->assertSame(1, DatabaseNotification::count());
    }

    public function test_the_bell_shows_the_unread_count_and_latest_notifications(): void
    {
        $this->notifyAboutMessage();
        $this->notifyAboutBooking()->markAsRead();

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('admin.notifications.unread', 1)
                ->has('admin.notifications.latest', 2)
                ->has('admin.notifications.latest.0', fn (Assert $item) => $item
                    ->hasAll(['id', 'type', 'title', 'body', 'url', 'read', 'created_at', 'time'])));
    }

    public function test_notifications_page_lists_and_filters_only_my_notifications(): void
    {
        $this->notifyAboutMessage();
        $this->notifyAboutBooking()->markAsRead();
        $this->notifyAboutMessage(User::factory()->create());

        $this->actingAs($this->admin)->get('/admin/notifications')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Notifications/Index')
                ->has('notifications.data', 2)
                ->where('counts', ['all' => 2, 'unread' => 1]));

        $this->actingAs($this->admin)->get('/admin/notifications?status=unread')
            ->assertInertia(fn (Assert $page) => $page->has('notifications.data', 1)->where('notifications.data.0.type', 'message'));

        $this->actingAs($this->admin)->get('/admin/notifications?type=consultation')
            ->assertInertia(fn (Assert $page) => $page->has('notifications.data', 1)->where('notifications.data.0.read', true));
    }

    public function test_opening_a_notification_marks_it_read_and_goes_to_its_page(): void
    {
        $notification = $this->notifyAboutBooking();

        $this->actingAs($this->admin)->get("/admin/notifications/{$notification->id}/open")
            ->assertRedirect($notification->data['url']);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_viewing_a_booking_marks_its_notification_read(): void
    {
        $notification = $this->notifyAboutBooking();
        $consultationId = (int) basename($notification->data['url']);

        $this->actingAs($this->admin)->get("/admin/consultations/{$consultationId}")->assertOk();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_admin_can_mark_one_notification_read_and_unread(): void
    {
        $notification = $this->notifyAboutMessage();

        $this->actingAs($this->admin)->patch("/admin/notifications/{$notification->id}/read")->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->admin)->patch("/admin/notifications/{$notification->id}/unread")->assertRedirect();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_admin_can_mark_all_as_read(): void
    {
        $this->notifyAboutMessage();
        $this->notifyAboutBooking();
        $othersNotification = $this->notifyAboutMessage(User::factory()->create());

        $this->actingAs($this->admin)->post('/admin/notifications/read-all')->assertSessionHas('success');

        $this->assertSame(0, $this->admin->unreadNotifications()->count());
        $this->assertNull($othersNotification->fresh()->read_at);
    }

    public function test_admin_can_delete_one_notification(): void
    {
        $notification = $this->notifyAboutMessage();
        $keep = $this->notifyAboutBooking();

        $this->actingAs($this->admin)->delete("/admin/notifications/{$notification->id}")->assertSessionHas('success');

        $this->assertNull($notification->fresh());
        $this->assertNotNull($keep->fresh());
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_admin_can_delete_read_or_all_notifications(): void
    {
        $unread = $this->notifyAboutMessage();
        $read = $this->notifyAboutBooking();
        $read->markAsRead();
        $othersNotification = $this->notifyAboutMessage(User::factory()->create());

        $this->actingAs($this->admin)->delete('/admin/notifications?only=read');
        $this->assertNull($read->fresh());
        $this->assertNotNull($unread->fresh());

        $this->actingAs($this->admin)->delete('/admin/notifications');
        $this->assertSame(0, $this->admin->notifications()->count());
        $this->assertNotNull($othersNotification->fresh());
    }

    public function test_admin_cannot_touch_another_admins_notification(): void
    {
        $notification = $this->notifyAboutMessage(User::factory()->create());

        $this->actingAs($this->admin)->patch("/admin/notifications/{$notification->id}/read")->assertNotFound();
        $this->actingAs($this->admin)->delete("/admin/notifications/{$notification->id}")->assertNotFound();
        $this->actingAs($this->admin)->get("/admin/notifications/{$notification->id}/open")->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }
}
