<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Tells admins that someone sent a message from the Contact Us page.
 */
class NewContactMessage extends Notification
{
    use Queueable;

    public function __construct(public ContactMessage $contactMessage) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $contactMessage = $this->contactMessage;

        $message = (new BrandedMailMessage)
            ->subject("New message: {$contactMessage->subject}")
            ->badge('New message')
            ->greeting("{$contactMessage->name} sent you a message")
            ->line($contactMessage->email
                ? 'Someone wrote to you from the Contact Us page. Reply to this email to answer them directly.'
                : 'Someone wrote to you from the Contact Us page. They left no email address, so please answer by phone or WhatsApp.')
            ->table('Sender', [
                'Name' => $contactMessage->name,
                'Phone' => [$contactMessage->phone, BrandedMailMessage::whatsAppUrl($contactMessage->phone)],
                'Email' => [$contactMessage->email, "mailto:{$contactMessage->email}"],
                'Subject' => $contactMessage->subject,
                'Received' => $contactMessage->created_at->timezone(config('site.consultation.timezone'))->format('j M Y, g:i A'),
            ])
            ->quote('Message', Str::limit($contactMessage->message, 1000))
            ->action('Open message', url($this->toArray($notifiable)['url']));

        return $contactMessage->email ? $message->replyTo($contactMessage->email, $contactMessage->name) : $message;
    }

    /**
     * @return array{type: string, title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'message',
            'title' => "New message from {$this->contactMessage->name}",
            'body' => Str::limit($this->contactMessage->subject, 80),
            'url' => route('admin.messages.show', $this->contactMessage, false),
        ];
    }
}
