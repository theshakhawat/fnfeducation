<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;
use Throwable;

/**
 * Emails an admin the link to choose a new password.
 */
class ResetAdminPassword extends Notification
{
    use Queueable;

    public function __construct(#[SensitiveParameter] public string $token) {}

    /**
     * Sends the email after the response, so its speed never reveals whether the account exists.
     */
    public static function sendTo(User $user, #[SensitiveParameter] string $token): void
    {
        defer(function () use ($user, $token): void {
            try {
                $user->notifyNow(new self($token));
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new BrandedMailMessage)
            ->subject('Reset your password — '.config('app.name'))
            ->greeting('Hello '.str($notifiable->name)->before(' ').',')
            ->line('We received a request to reset the password of your admin account.')
            ->action('Choose a new password', $this->resetUrl($notifiable))
            ->line("This link expires in {$minutes} minutes and can be used once.")
            ->line('If you did not ask for this, ignore this email. Your password stays the same.');
    }

    /**
     * Built from APP_URL, not the request's host: a forged Host header must
     * never put another website's address in this email.
     */
    private function resetUrl(User $user): string
    {
        return rtrim((string) config('app.url'), '/').route('password.reset', [
            'token' => $this->token,
            'email' => $user->getEmailForPasswordReset(),
        ], false);
    }
}
