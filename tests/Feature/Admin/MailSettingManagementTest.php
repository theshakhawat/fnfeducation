<?php

namespace Tests\Feature\Admin;

use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\MailSettingsTest;
use App\Notifications\NewConsultationBooked;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MailSettingManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['email' => 'admin@fnf.test']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'info@fnfeducation.com',
            'mail_password' => 'app-password-1234',
            'mail_from_address' => 'Info@FNFeducation.com',
            'mail_from_name' => 'FNF Education',
            'mail_notify_bookings' => true,
            'mail_notify_messages' => false,
            ...$overrides,
        ];
    }

    public function test_guests_cannot_manage_mail_settings(): void
    {
        $this->get('/admin/mail-settings')->assertRedirect(route('login'));
        $this->put('/admin/mail-settings', $this->validPayload())->assertRedirect(route('login'));
        $this->post('/admin/mail-settings/test', ['test_email' => 'x@example.com'])->assertRedirect(route('login'));
        $this->assertFalse(Setting::hasMailSettings());
    }

    public function test_edit_page_falls_back_to_env_values_and_never_sends_the_password(): void
    {
        config(['mail.default' => 'log', 'mail.from.address' => 'env@example.com']);

        $this->actingAs($this->admin)->get('/admin/mail-settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MailSettings/Edit')
                ->where('configured', false)
                ->where('hasPassword', false)
                ->where('settings.mail_mailer', 'log')
                ->where('settings.mail_from_address', 'env@example.com')
                ->missing('settings.mail_password')
                ->has('recipients', 1));

        Setting::saveMail($this->validPayload());

        $this->actingAs($this->admin)->get('/admin/mail-settings')
            ->assertInertia(fn (Assert $page) => $page
                ->where('configured', true)
                ->where('hasPassword', true)
                ->where('settings.mail_host', 'smtp.gmail.com')
                ->missing('settings.mail_password'));
    }

    public function test_admin_can_save_mail_settings_with_an_encrypted_password(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/mail-settings', $this->validPayload())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $mail = Setting::mail();
        $this->assertSame('smtp.gmail.com', $mail['mail_host']);
        $this->assertSame(587, $mail['mail_port']);
        $this->assertSame('info@fnfeducation.com', $mail['mail_from_address']);
        $this->assertSame('app-password-1234', $mail['mail_password']);
        $this->assertTrue($mail['mail_notify_bookings']);
        $this->assertFalse($mail['mail_notify_messages']);

        $stored = Setting::where('key', 'mail_password')->value('value');
        $this->assertNotSame('app-password-1234', $stored);
        $this->assertStringNotContainsString('app-password', $stored);
    }

    public function test_mail_settings_are_never_shared_with_the_website(): void
    {
        Setting::saveMail($this->validPayload());

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->missing('site.mail_host')
            ->missing('site.mail_password'))
            ->assertDontSee('app-password-1234');
    }

    public function test_an_empty_password_keeps_the_saved_one_and_it_can_be_removed(): void
    {
        $this->actingAs($this->admin)->put('/admin/mail-settings', $this->validPayload());

        $this->actingAs($this->admin)->put('/admin/mail-settings', $this->validPayload(['mail_password' => '', 'mail_host' => 'smtp.zoho.com']));
        $this->assertSame('app-password-1234', Setting::mail()['mail_password']);
        $this->assertSame('smtp.zoho.com', Setting::mail()['mail_host']);

        $this->actingAs($this->admin)->put('/admin/mail-settings', $this->validPayload(['mail_password' => '', 'remove_password' => true]));
        $this->assertNull(Setting::mail()['mail_password']);
    }

    public function test_server_fields_are_not_needed_for_the_log_mailer(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/mail-settings', $this->validPayload(['mail_mailer' => 'log', 'mail_host' => '', 'mail_port' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame('log', Setting::mail()['mail_mailer']);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidSettings(): array
    {
        return [
            'unknown mailer' => [['mail_mailer' => 'pigeon'], 'mail_mailer'],
            'missing host' => [['mail_host' => ''], 'mail_host'],
            'host with a scheme' => [['mail_host' => 'https://smtp.gmail.com'], 'mail_host'],
            'port out of range' => [['mail_port' => 70000], 'mail_port'],
            'unknown encryption' => [['mail_encryption' => 'rot13'], 'mail_encryption'],
            'invalid sender email' => [['mail_from_address' => 'not-an-email'], 'mail_from_address'],
            'missing sender name' => [['mail_from_name' => ''], 'mail_from_name'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidSettings')]
    public function test_mail_settings_are_validated(array $overrides, string $field): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/mail-settings', $this->validPayload($overrides))
            ->assertSessionHasErrors($field);

        $this->assertFalse(Setting::hasMailSettings());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool, 3: bool}>
     */
    public static function encryptions(): array
    {
        return [
            'tls' => ['tls', 'smtp', true, true],
            'ssl' => ['ssl', 'smtps', true, false],
            'none' => ['none', 'smtp', false, false],
        ];
    }

    #[DataProvider('encryptions')]
    public function test_saved_settings_replace_the_env_mail_config(string $encryption, string $scheme, bool $autoTls, bool $requireTls): void
    {
        Setting::saveMail($this->validPayload(['mail_encryption' => $encryption, 'mail_from_address' => 'info@fnfeducation.com']));
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();

        $this->app->make('mail.manager');

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('app-password-1234', config('mail.mailers.smtp.password'));
        $this->assertSame($scheme, config('mail.mailers.smtp.scheme'));
        $this->assertSame($autoTls, config('mail.mailers.smtp.auto_tls'));
        $this->assertSame($requireTls, config('mail.mailers.smtp.require_tls'));
        $this->assertSame('info@fnfeducation.com', config('mail.from.address'));
    }

    public function test_env_mail_config_is_kept_until_settings_are_saved(): void
    {
        config(['mail.default' => 'array', 'mail.mailers.smtp.host' => 'env-host']);
        $this->app->forgetInstance('mail.manager');

        $this->app->make('mail.manager');

        $this->assertSame('array', config('mail.default'));
        $this->assertSame('env-host', config('mail.mailers.smtp.host'));
    }

    public function test_admin_can_send_a_test_email(): void
    {
        Notification::fake();
        Setting::saveMail($this->validPayload(['mail_mailer' => 'log']));

        $this->actingAs($this->admin)
            ->post('/admin/mail-settings/test', ['test_email' => 'check@example.com'])
            ->assertSessionHas('success');

        Notification::assertSentOnDemand(
            MailSettingsTest::class,
            fn (MailSettingsTest $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'check@example.com',
        );
    }

    public function test_a_failing_mail_server_is_reported_instead_of_crashing(): void
    {
        Setting::saveMail($this->validPayload(['mail_host' => '127.0.0.1', 'mail_port' => 1, 'mail_encryption' => 'none']));

        $this->actingAs($this->admin)
            ->post('/admin/mail-settings/test', ['test_email' => 'check@example.com'])
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $message) => str_starts_with($message, 'The test email could not be sent:'));
    }

    public function test_test_email_needs_a_valid_address(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/mail-settings/test', ['test_email' => 'nope'])
            ->assertSessionHasErrors('test_email');
    }

    public function test_admins_get_booking_emails_only_when_switched_on(): void
    {
        Notification::fake();
        $this->withoutDefer();
        $country = Country::factory()->create();
        $booking = fn () => $this->post('/book-consultation', [
            ...Consultation::factory()->make(['country_id' => $country->id])->only(['full_name', 'phone', 'country_id', 'last_education', 'result']),
            'email' => '',
            'study_level' => 'master',
            'has_language_test' => false,
            'preferred_date' => now(config('site.consultation.timezone'))->next('Monday')->toDateString(),
            'preferred_time' => '11:00',
        ])->assertSessionHasNoErrors();

        $booking();
        Notification::assertSentTo($this->admin, NewConsultationBooked::class, fn ($notification, array $channels) => $channels === ['database']);
        Notification::assertSentTimes(NewConsultationBooked::class, 1);

        Setting::saveMail($this->validPayload(['mail_notify_bookings' => true]));
        $this->travel(61)->seconds();
        $booking();
        Notification::assertSentTo($this->admin, NewConsultationBooked::class, fn ($notification, array $channels) => $channels === ['mail']);
    }

    public function test_admins_get_message_emails_when_switched_on(): void
    {
        Notification::fake();
        $this->withoutDefer();
        Setting::saveMail($this->validPayload(['mail_notify_messages' => true]));

        $this->post('/contact', [
            'name' => 'Nusrat',
            'phone' => '01712345678',
            'email' => 'nusrat@example.com',
            'subject' => 'Visa question',
            'message' => 'How long does a UK visa take?',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($this->admin, NewContactMessage::class, fn ($notification, array $channels) => $channels === ['mail']);

        $mail = (new NewContactMessage(ContactMessage::sole()))->toMail($this->admin);
        $this->assertSame('New message: Visa question', $mail->subject);
        $this->assertSame([['nusrat@example.com', 'Nusrat']], $mail->replyTo);
    }

    public function test_a_broken_mail_server_never_breaks_a_booking(): void
    {
        $this->withoutDefer();
        Setting::saveMail($this->validPayload(['mail_host' => '127.0.0.1', 'mail_port' => 1, 'mail_encryption' => 'none', 'mail_notify_messages' => true]));

        $this->post('/contact', [
            'name' => 'Nusrat',
            'phone' => '01712345678',
            'subject' => 'Visa question',
            'message' => 'How long does a UK visa take?',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(1, ContactMessage::count());
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_no_email_is_attempted_while_the_host_is_the_example(): void
    {
        Notification::fake();
        $this->withoutDefer();
        DB::table('settings')->insert([
            ['key' => 'mail_mailer', 'value' => 'smtp'],
            ['key' => 'mail_host', 'value' => 'mail.yourdomain.com'],
            ['key' => 'mail_notify_messages', 'value' => '1'],
        ]);
        Cache::flush();

        $this->assertFalse(Setting::canSendMail());

        $this->post('/contact', [
            'name' => 'Nusrat',
            'phone' => '01712345678',
            'subject' => 'Visa question',
            'message' => 'How long does a UK visa take?',
        ])->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo($this->admin, NewContactMessage::class, fn ($notification, array $channels) => $channels === ['database']);
        Notification::assertSentTimes(NewContactMessage::class, 1);
    }

    public function test_the_example_host_cannot_be_saved(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/mail-settings', $this->validPayload(['mail_host' => 'mail.yourdomain.com']))
            ->assertSessionHasErrors(['mail_host' => 'Replace "yourdomain.com" with your own domain, e.g. mail.fnfeducation.com.']);

        $this->assertFalse(Setting::hasMailSettings());
    }
}
