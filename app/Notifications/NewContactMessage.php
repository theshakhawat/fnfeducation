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
        $message = (new MailMessage)
            ->subject("New message: {$this->contactMessage->subject}")
            ->greeting('New message from the website')
            ->line("**{$this->contactMessage->name}** · {$this->contactMessage->phone}".($this->contactMessage->email ? " · {$this->contactMessage->email}" : ''))
            ->line("**Subject:** {$this->contactMessage->subject}")
            ->line(Str::limit($this->contactMessage->message, 1000))
            ->action('Open message', url($this->toArray($notifiable)['url']));

        return $this->contactMessage->email ? $message->replyTo($this->contactMessage->email, $this->contactMessage->name) : $message;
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
