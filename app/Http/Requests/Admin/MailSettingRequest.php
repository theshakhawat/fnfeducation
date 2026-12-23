<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MailSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mail_host' => strtolower(trim((string) $this->input('mail_host'))),
            'mail_username' => trim((string) $this->input('mail_username')),
            'mail_from_address' => strtolower(trim((string) $this->input('mail_from_address'))),
            'mail_from_name' => trim((string) $this->input('mail_from_name')),
            'remove_password' => $this->boolean('remove_password'),
            'mail_notify_bookings' => $this->boolean('mail_notify_bookings'),
            'mail_notify_messages' => $this->boolean('mail_notify_messages'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mail_mailer' => ['required', Rule::in(array_keys(Setting::MAILERS))],
            'mail_host' => ['exclude_unless:mail_mailer,smtp', 'required', 'string', 'max:255', 'regex:/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', 'not_regex:/(^|\.)yourdomain\.com$/'],
            'mail_port' => ['exclude_unless:mail_mailer,smtp', 'required', 'integer', 'between:1,65535'],
            'mail_encryption' => ['exclude_unless:mail_mailer,smtp', 'required', Rule::in(array_keys(Setting::MAIL_ENCRYPTIONS))],
            'mail_username' => ['exclude_unless:mail_mailer,smtp', 'nullable', 'string', 'max:255'],
            'mail_password' => ['exclude_unless:mail_mailer,smtp', 'nullable', 'string', 'max:255'],
            'remove_password' => ['boolean'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:100'],
            'mail_notify_bookings' => ['boolean'],
            'mail_notify_messages' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mail_mailer' => 'mailer',
            'mail_host' => 'SMTP host',
            'mail_port' => 'port',
            'mail_encryption' => 'encryption',
            'mail_username' => 'username',
            'mail_password' => 'password',
            'mail_from_address' => 'sender email',
            'mail_from_name' => 'sender name',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mail_host.regex' => 'Enter only the server name, e.g. smtp.gmail.com (no http:// or spaces).',
            'mail_host.not_regex' => 'Replace "yourdomain.com" with your own domain, e.g. mail.fnfeducation.com.',
        ];
    }

    /**
     * The values to save. A blank password keeps the saved one, unless "remove" is ticked.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $values = $this->safe()->except(['remove_password']);

        if ($this->boolean('remove_password')) {
            $values['mail_password'] = '';
        } elseif (blank($values['mail_password'] ?? null)) {
            $values['mail_password'] = null;
        }

        return $values;
    }
}
