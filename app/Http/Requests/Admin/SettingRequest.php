<?php

namespace App\Http\Requests\Admin;

use App\Rules\BangladeshiPhone;
use App\Rules\SafeLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'topbar_enabled' => $this->boolean('topbar_enabled'),
            'topbar_note' => trim((string) $this->input('topbar_note')),
            'topbar_note_url' => trim((string) $this->input('topbar_note_url')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => BangladeshiPhone::clean($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'topbar_enabled' => ['boolean'],
            'topbar_note' => ['nullable', 'string', 'max:120'],
            'topbar_note_url' => ['nullable', 'string', 'max:255', new SafeLink],
            'phone' => ['required', 'string', new BangladeshiPhone],
            'email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'office_hours' => ['required', 'string', 'max:100'],
        ];
    }
}
