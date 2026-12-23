<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email sent by "Send test email" on Admin → Mail Settings.
 */
class MailSettingsTest extends Notification
{
    use Queueable;

    public function __construct(public string $sentBy) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new BrandedMailMessage)
            ->subject('Test email from '.Setting::general()['site_name'])
            ->greeting('It works!')
            ->line('Your mail settings are correct — this test email was sent successfully.')
            ->line("Sent by {$this->sentBy} from the admin panel on ".now(config('site.consultation.timezone'))->format('j M Y, g:i A').'.')
            ->action('Open the admin panel', route('admin.dashboard'));
    }
}
