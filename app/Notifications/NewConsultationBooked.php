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
        $consultation = $this->consultation->loadMissing(['country:id,name', 'course:id,title,university_id', 'course.university:id,name']);

        return (new BrandedMailMessage)
            ->subject("New consultation booking: {$consultation->full_name}")
            ->badge('New booking')
            ->greeting("{$consultation->full_name} booked a consultation")
            ->line('A student booked an office visit on the website. Please contact them to confirm it.')
            ->table('Visit', [
                'Date' => $consultation->preferred_date->format('l, j F Y'),
                'Time' => date('g:i A', strtotime($consultation->preferred_time)),
                'Reference' => $consultation->reference(),
            ])
            ->table('Student', [
                'Name' => $consultation->full_name,
                'WhatsApp' => [$consultation->phone, BrandedMailMessage::whatsAppUrl($consultation->phone)],
                'Email' => [$consultation->email, "mailto:{$consultation->email}"],
                'Last education' => $consultation->last_education,
                'Result' => $consultation->result,
                'IELTS' => $consultation->has_ielts ? "Score {$consultation->ielts_score}" : 'Not taken',
            ])
            ->table('Study plan', [
                'Destination' => $consultation->country?->name,
                'Level' => $consultation->study_level?->label(),
                'Course' => $consultation->course?->title,
                'University' => $consultation->course?->university?->name,
            ])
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
