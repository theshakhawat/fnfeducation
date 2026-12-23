<?php

namespace Tests\Feature\Admin;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\Country;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ConsultationConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ConsultationConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->withoutDefer();
        $this->admin = User::factory()->create();
    }

    private function setUpMail(): void
    {
        Setting::saveMail([
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'info@fnfeducation.com',
            'mail_password' => 'app-password-1234',
            'mail_from_address' => 'info@fnfeducation.com',
            'mail_from_name' => 'FNF Education',
            'mail_notify_bookings' => false,
            'mail_notify_messages' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pendingBooking(array $attributes = []): Consultation
    {
        return Consultation::factory()->create([
            'full_name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
            'preferred_date' => '2026-12-27',
            'preferred_time' => '11:30',
            'status' => ConsultationStatus::Pending,
            ...$attributes,
        ]);
    }

    public function test_new_bookings_start_as_pending(): void
    {
        $this->assertSame(ConsultationStatus::Pending, Consultation::factory()->make()->status);
    }

    public function test_confirming_a_booking_emails_the_student(): void
    {
        $this->setUpMail();
        $booking = $this->pendingBooking();

        $this->actingAs($this->admin)
            ->put("/admin/consultations/{$booking->id}", ['status' => 'confirmed', 'admin_note' => 'Internal only', 'student_message' => 'Ask for Mr. Karim at the desk.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Consultation updated successfully. A confirmation email is on its way to rahim@example.com.');

        Notification::assertSentOnDemand(ConsultationConfirmed::class, function (ConsultationConfirmed $notification, array $channels, AnonymousNotifiable $notifiable) use ($booking) {
            return $notifiable->routes['mail'] === ['rahim@example.com' => 'Rahim Uddin']
                && $notification->consultation->is($booking)
                && $notification->messageFromOffice === 'Ask for Mr. Karim at the desk.';
        });

        $this->assertSame('Internal only', $booking->fresh()->admin_note);
    }

    public function test_the_email_has_the_visit_details_but_not_the_admin_note(): void
    {
        $booking = $this->pendingBooking(['admin_note' => 'Secret internal note', 'status' => ConsultationStatus::Confirmed]);

        $mail = (new ConsultationConfirmed($booking, 'Ask for Mr. Karim.'))->toMail(new AnonymousNotifiable);
        $text = implode("\n", $mail->introLines);

        $this->assertSame('Your consultation is confirmed — '.config('app.name'), $mail->subject);
        $this->assertStringContainsString('Sunday, 27 December 2026', $text);
        $this->assertStringContainsString('11:30 AM', $text);
        $this->assertStringContainsString($booking->reference(), $text);
        $this->assertStringContainsString('Ask for Mr. Karim.', $text);
        $this->assertStringNotContainsString('Secret internal note', $text.implode("\n", $mail->outroLines));
    }

    public function test_the_quick_confirm_button_also_emails_the_student(): void
    {
        $this->setUpMail();
        $booking = $this->pendingBooking();

        $this->actingAs($this->admin)
            ->patch("/admin/consultations/{$booking->id}/status", ['status' => 'confirmed'])
            ->assertSessionHas('success', "Rahim Uddin's booking marked as confirmed. A confirmation email is on its way to rahim@example.com.");

        Notification::assertSentOnDemandTimes(ConsultationConfirmed::class, 1);
    }

    public function test_no_email_without_an_email_address(): void
    {
        $this->setUpMail();
        $booking = $this->pendingBooking(['email' => null]);

        $this->actingAs($this->admin)
            ->put("/admin/consultations/{$booking->id}", ['status' => 'confirmed'])
            ->assertSessionHas('success', 'Consultation updated successfully. This booking has no email address — please let them know on WhatsApp.');

        Notification::assertNothingSent();
        $this->assertSame(ConsultationStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_no_email_while_mail_settings_are_missing(): void
    {
        $booking = $this->pendingBooking();

        $this->actingAs($this->admin)
            ->put("/admin/consultations/{$booking->id}", ['status' => 'confirmed'])
            ->assertSessionHas('success', 'Consultation updated successfully. The confirmation email was not sent because Mail Settings are not set up.');

        Notification::assertNothingSent();
    }

    public function test_no_email_for_other_statuses_or_when_it_was_already_confirmed(): void
    {
        $this->setUpMail();
        $pending = $this->pendingBooking();
        $confirmed = $this->pendingBooking(['status' => ConsultationStatus::Confirmed]);

        $this->actingAs($this->admin)->put("/admin/consultations/{$pending->id}", ['status' => 'cancelled']);
        $this->actingAs($this->admin)->put("/admin/consultations/{$confirmed->id}", ['status' => 'confirmed', 'admin_note' => 'Called again']);

        Notification::assertNothingSent();
        $this->assertSame('Called again', $confirmed->fresh()->admin_note);
    }

    public function test_the_message_to_the_student_is_limited(): void
    {
        $booking = $this->pendingBooking();

        $this->actingAs($this->admin)
            ->put("/admin/consultations/{$booking->id}", ['status' => 'confirmed', 'student_message' => str_repeat('a', 2001)])
            ->assertSessionHasErrors('student_message');

        $this->assertSame(ConsultationStatus::Pending, $booking->fresh()->status);
    }

    public function test_the_thank_you_page_knows_the_students_email(): void
    {
        $this->travelTo(now(config('site.consultation.timezone'))->next('Monday')->setTime(9, 0));
        $country = Country::factory()->create();

        $this->post('/book-consultation', [
            'full_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'email' => 'rahim@example.com',
            'country_id' => $country->id,
            'study_level' => 'master',
            'last_education' => "Bachelor's",
            'result' => 'CGPA 3.50',
            'has_ielts' => false,
            'preferred_date' => now(config('site.consultation.timezone'))->addDay()->toDateString(),
            'preferred_time' => '11:00',
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('booking.email', 'rahim@example.com')
            ->assertSessionHas('booking.reference', Consultation::sole()->reference());

        $this->assertSame(ConsultationStatus::Pending, Consultation::sole()->status);
    }
}
