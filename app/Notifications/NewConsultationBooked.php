<?php

namespace App\Notifications;

use App\Models\Consultation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells admins that a student booked a consultation on the website.
 */
class NewConsultationBooked extends Notification
{
    use Queueable;

    public function __construct(public Consultation $consultation) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $consultation = $this->consultation->loadMissing(['country:id,name', 'course:id,title']);

        return (new MailMessage)
            ->subject("New consultation booking: {$consultation->full_name}")
            ->greeting('New consultation booking')
            ->line("**{$consultation->full_name}** booked an office visit on **".$consultation->preferred_date->format('l, j F Y').'** at **'.date('g:i A', strtotime($consultation->preferred_time)).'**.')
            ->line("WhatsApp: {$consultation->phone}".($consultation->email ? " · Email: {$consultation->email}" : ''))
            ->line('Destination: '.($consultation->country?->name ?? '—').' · Level: '.$consultation->study_level->label().($consultation->course ? " · Course: {$consultation->course->title}" : ''))
            ->action('View booking', url($this->toArray($notifiable)['url']));
    }

    /**
     * @return array{type: string, title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        $visit = $this->consultation->preferred_date->format('j M Y').' at '.date('g:i A', strtotime($this->consultation->preferred_time));

        return [
            'type' => 'consultation',
            'title' => "New booking from {$this->consultation->full_name}",
            'body' => "Office visit on {$visit} · {$this->consultation->phone}",
            'url' => route('admin.consultations.show', $this->consultation, false),
        ];
    }
}
