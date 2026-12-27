<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;

/**
 * An admin account. The website has no public sign-up: every user manages the site.
 */
#[Fillable(['name', 'email', 'phone', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Admins whose accounts are switched on (they receive website notifications).
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Whether this account can open the admin panel: any account that is switched on.
     */
    public function isAdmin(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Mark this admin's unread notifications about one admin page (e.g. a booking) as read.
     */
    public function markNotificationsReadFor(string $url): void
    {
        $this->unreadNotifications()->where('data->url', $url)->update(['read_at' => now()]);
    }

    /**
     * A notification in the shape the admin panel shows it.
     *
     * @return array{id: string, type: string, title: string, body: string, url: string, read: bool, created_at: string, time: string}
     */
    public function presentNotification(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->data['type'] ?? 'general',
            'title' => $notification->data['title'] ?? 'Notification',
            'body' => $notification->data['body'] ?? '',
            'url' => $notification->data['url'] ?? '',
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at->toIso8601String(),
            'time' => $notification->created_at->diffForHumans(),
        ];
    }
}
