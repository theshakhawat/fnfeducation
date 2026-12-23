<?php

namespace App\Notifications;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Throwable;

/**
 * Tells every active admin about something that happened on the website: always
 * in the admin panel, and by email when it is switched on in Mail Settings.
 */
class AdminNotifier
{
    /**
     * @param  'bookings'|'messages'  $topic
     */
    public static function send(Notification $notification, string $topic): void
    {
        $admins = User::active()->get();

        Notifications::send($admins, $notification);

        if (! Setting::mail()["mail_notify_{$topic}"] || ! Setting::canSendMail()) {
            return;
        }

        // Email after the response is sent, so a slow or broken mail server never
        // delays or breaks the visitor's booking or message.
        defer(function () use ($admins, $notification): void {
            try {
                Notifications::sendNow($admins, $notification, ['mail']);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
