<?php

namespace App\Notifications;

use App\Models\Consultation;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Throwable;

/**
 * Emails a student that the office has confirmed their consultation visit.
 */
class ConsultationConfirmed extends Notification
{
    use Queueable;

    public function __construct(public Consultation $consultation, public ?string $messageFromOffice = null) {}

    /**
     * Sends the email when the booking has an address and mail is set up.
     * Returns whether an email was sent on its way.
     */
    public static function sendFor(Consultation $consultation, ?string $messageFromOffice = null): bool
    {
        if (blank($consultation->email) || ! Setting::canSendMail()) {
            return false;
        }

        $notification = new self($consultation, filled($messageFromOffice) ? trim($messageFromOffice) : null);

        // After the response, so a slow mail server never holds up the admin.
        defer(function () use ($consultation, $notification): void {
            try {
                Notifications::route('mail', [$consultation->email => $consultation->full_name])->notifyNow($notification);
            } catch (Throwable $exception) {
                report($exception);
            }
        });

        return true;
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $consultation = $this->consultation->loadMissing(['country:id,name', 'course:id,title']);
        $site = Setting::values();
        $siteName = config('app.name');

        $mail = (new BrandedMailMessage)
            ->subject("Your consultation is confirmed — {$siteName}")
            ->badge('Confirmed')
            ->greeting('Hello '.str($consultation->full_name)->before(' ').',')
            ->line('Good news! Your free consultation at our office is confirmed.')
            ->table('Your visit', [
                'Date' => $consultation->preferred_date->format('l, j F Y'),
                'Time' => date('g:i A', strtotime($consultation->preferred_time)),
                'Office' => $site['address'],
                'Reference' => $consultation->reference(),
                'Topic' => collect([$consultation->course?->title, $consultation->country?->name])->filter()->implode(' · '),
            ]);

        if ($this->messageFromOffice) {
            $mail->quote('Message from our team', $this->messageFromOffice);
        }

        // Without a button, MailMessage would count these as intro lines and show them above the table.
        $mail->outroLines = ['Please bring your academic certificates, transcripts and passport (if you have one). If you can no longer come, call or WhatsApp us on '.$site['phone'].'.'];

        return $mail->salutation("See you soon,\n{$siteName}");
    }
}
