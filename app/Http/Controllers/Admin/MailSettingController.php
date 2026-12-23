<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MailSettingRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\MailSettingsTest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MailSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        $mail = Setting::mail();
        $configured = Setting::hasMailSettings();

        return Inertia::render('Admin/MailSettings/Edit', [
            'settings' => [
                ...collect($mail)->except('mail_password')->all(),
                // Before the first save, show what .env is using.
                'mail_mailer' => $configured ? $mail['mail_mailer'] : (array_key_exists(config('mail.default'), Setting::MAILERS) ? config('mail.default') : 'smtp'),
                'mail_from_address' => $configured ? $mail['mail_from_address'] : (string) config('mail.from.address'),
                'mail_from_name' => $configured ? $mail['mail_from_name'] : (string) config('mail.from.name'),
            ],
            'hasPassword' => $mail['mail_password'] !== null,
            'configured' => $configured,
            'mailers' => collect(Setting::MAILERS)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values(),
            'encryptions' => collect(Setting::MAIL_ENCRYPTIONS)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values(),
            'recipients' => User::active()->orderBy('name')->get(['name', 'email']),
        ]);
    }

    public function update(MailSettingRequest $request): RedirectResponse
    {
        Setting::saveMail($request->settings());

        return back()->with('success', 'Mail settings saved.');
    }

    /**
     * Send a test email with the saved settings and report the mail server's answer.
     */
    public function test(Request $request): RedirectResponse
    {
        $validated = $request->validate(['test_email' => ['required', 'email', 'max:255']], [], ['test_email' => 'email address']);

        // Use the settings saved a moment ago, not a mailer created earlier in this request.
        if (Setting::hasMailSettings()) {
            config(Setting::mailConfig());
        }
        Mail::purge();

        try {
            Notification::route('mail', $validated['test_email'])->notifyNow(new MailSettingsTest($request->user()->name));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'The test email could not be sent: '.Str::limit($exception->getMessage(), 300));
        }

        $note = config('mail.default') === 'log' ? ' (the mailer is "log", so it was written to the log file instead of being sent)' : '';

        return back()->with('success', "Test email sent to {$validated['test_email']}{$note}.");
    }
}
