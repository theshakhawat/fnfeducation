<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\User;
use App\Notifications\NewConsultationBooked;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class AdminAlertEmailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Send through the in-memory mailer and return the finished email.
     */
    private function deliver(Notification $notification): Email
    {
        User::factory()->create()->notifyNow($notification, ['mail']);

        return Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    }

    public function test_booking_email_has_every_detail_in_html_and_plain_text(): void
    {
        $booking = Consultation::factory()->create([
            'full_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'email' => 'rahim@example.com',
            'country_id' => Country::factory()->create(['name' => 'Canada']),
            'last_education' => 'HSC / A-Level',
            'result' => 'GPA 4.80',
            'has_ielts' => true,
            'ielts_score' => 6.5,
            'preferred_date' => '2026-12-27',
            'preferred_time' => '11:30',
        ]);

        $email = $this->deliver(new NewConsultationBooked($booking));

        foreach ([$email->getHtmlBody(), $email->getTextBody()] as $body) {
            foreach ([$booking->reference(), 'Rahim Uddin', '01712345678', 'rahim@example.com', 'Canada', 'HSC / A-Level', 'GPA 4.80', 'Score 6.5', 'Sunday, 27 December 2026', '11:30 AM', "/admin/consultations/{$booking->id}"] as $detail) {
                $this->assertStringContainsString($detail, $body);
            }
        }
        $this->assertStringContainsString('https://wa.me/8801712345678', $email->getHtmlBody());
    }

    public function test_details_the_student_left_out_have_no_row(): void
    {
        $booking = Consultation::factory()->create(['email' => null, 'course_id' => null, 'has_ielts' => false, 'ielts_score' => null]);

        $text = $this->deliver(new NewConsultationBooked($booking))->getTextBody();

        $this->assertStringNotContainsString('- Email:', $text);
        $this->assertStringNotContainsString('- Course:', $text);
        $this->assertStringContainsString('- IELTS: Not taken', $text);
    }

    public function test_visitor_input_is_escaped_and_keeps_its_line_breaks(): void
    {
        $contactMessage = ContactMessage::factory()->create([
            'name' => '<script>alert(1)</script>',
            'message' => "First & line\n<a href=\"https://evil.example\">[Click](https://evil.example)</a>",
        ]);

        $email = $this->deliver(new NewContactMessage($contactMessage));

        $this->assertStringNotContainsString('<script>', $email->getHtmlBody());
        $this->assertStringNotContainsString('href="https://evil.example', $email->getHtmlBody());
        $this->assertStringContainsString("First &amp; line<br />\n", $email->getHtmlBody());
        $this->assertStringContainsString('First & line', $email->getTextBody());
    }

    public function test_the_logo_is_embedded_and_the_email_still_works_without_one(): void
    {
        Storage::fake('public');
        $contactMessage = ContactMessage::factory()->create();

        $this->assertStringNotContainsString('<img', $this->deliver(new NewContactMessage($contactMessage))->getHtmlBody());

        Mail::mailer()->getSymfonyTransport()->flush();
        Storage::disk('public')->put('site/logo.png', 'logo');
        $email = $this->deliver(new NewContactMessage($contactMessage));

        $this->assertStringContainsString('src="cid:', $email->getHtmlBody());
        $this->assertCount(1, $email->getAttachments());
    }
}
