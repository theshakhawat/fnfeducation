<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Nusrat Jahan',
            'phone' => '01712-345678',
            'email' => ' Nusrat@Example.com ',
            'subject' => 'IELTS requirement for Canada',
            'message' => 'What IELTS score do I need for a diploma in Canada?',
            ...$overrides,
        ];
    }

    public function test_contact_page_shows_the_page_block_and_office_details(): void
    {
        Setting::saveMany(['phone' => '01999000000']);

        $this->get('/contact')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Contact')
                ->where('page.form_title', 'Send us a message')
                ->has('page.hours', 2)
                ->where('site.phone', '01999000000'));
    }

    public function test_visitor_can_send_a_message_and_active_admins_are_notified(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $blockedAdmin = User::factory()->inactive()->create();

        $this->from('/contact')
            ->post('/contact', $this->validPayload())
            ->assertRedirect('/contact')
            ->assertSessionHas('success');

        $message = ContactMessage::sole();
        $this->assertSame('nusrat@example.com', $message->email);
        $this->assertSame('01712345678', $message->phone);
        $this->assertNull($message->read_at);

        Notification::assertSentTo($admin, NewContactMessage::class, fn (NewContactMessage $notification) => $notification->contactMessage->is($message));
        Notification::assertNotSentTo($blockedAdmin, NewContactMessage::class);
    }

    public function test_the_notification_links_to_the_message(): void
    {
        $admin = User::factory()->create();

        $this->post('/contact', $this->validPayload(['email' => '']));

        $message = ContactMessage::sole();
        $this->assertNull($message->email);
        $this->assertSame([
            'type' => 'message',
            'title' => 'New message from Nusrat Jahan',
            'body' => 'IELTS requirement for Canada',
            'url' => "/admin/messages/{$message->id}",
        ], $admin->notifications()->sole()->data);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidMessages(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'missing phone' => [['phone' => ''], 'phone'],
            'invalid phone' => [['phone' => 'call me'], 'phone'],
            'phone over 11 digits' => [['phone' => '017123456789'], 'phone'],
            'phone with the country code' => [['phone' => '+8801712345678'], 'phone'],
            'foreign phone' => [['phone' => '+1 (444) 622-1105'], 'phone'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'missing subject' => [['subject' => ''], 'subject'],
            'subject too long' => [['subject' => str_repeat('a', 151)], 'subject'],
            'message too short' => [['message' => 'Hi'], 'message'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidMessages')]
    public function test_messages_are_validated(array $overrides, string $field): void
    {
        $this->post('/contact', $this->validPayload($overrides))->assertSessionHasErrors($field);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_only_one_message_a_minute_is_allowed_per_ip(): void
    {
        $this->from('/contact')->post('/contact', $this->validPayload())->assertSessionHas('success');

        $this->from('/contact')->post('/contact', $this->validPayload())
            ->assertRedirect('/contact')
            ->assertSessionHasErrors(['rate_limit' => 'You have sent too many messages. Please try again in 60 seconds.']);
        $this->assertSame(1, ContactMessage::count());

        $this->travel(61)->seconds();
        $this->from('/contact')->post('/contact', $this->validPayload())->assertSessionHas('success');
        $this->assertSame(2, ContactMessage::count());
    }

    public function test_at_most_five_messages_a_day_are_allowed_per_ip(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/contact', $this->validPayload())->assertSessionHasNoErrors();
            $this->travel(61)->seconds();
        }

        $this->post('/contact', $this->validPayload())->assertSessionHasErrors('rate_limit');
        $this->assertSame(5, ContactMessage::count());

        $this->travel(1)->days();
        $this->post('/contact', $this->validPayload())->assertSessionHasNoErrors();
        $this->assertSame(6, ContactMessage::count());
    }

    public function test_failed_validation_does_not_use_up_the_limit(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->post('/contact', $this->validPayload(['message' => 'Hi']))->assertSessionHasErrors('message');
        }

        $this->post('/contact', $this->validPayload())->assertSessionHasNoErrors();
        $this->assertSame(1, ContactMessage::count());

        // The successful message right after a mistake still counts.
        $this->post('/contact', $this->validPayload())->assertSessionHasErrors('rate_limit');
    }

    public function test_the_limit_is_per_ip_address(): void
    {
        $this->post('/contact', $this->validPayload())->assertSessionHasNoErrors();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post('/contact', $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, ContactMessage::count());
    }
}
