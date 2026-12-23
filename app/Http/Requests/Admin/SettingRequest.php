<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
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

        if (is_array($this->input('extra_phones'))) {
            $this->merge([
                'extra_phones' => array_map(fn (mixed $phone): string => is_scalar($phone) ? BangladeshiPhone::clean($phone) : '', array_values($this->input('extra_phones'))),
            ]);
        }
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
            'extra_phones' => ['sometimes', 'array', 'max:'.Setting::MAX_EXTRA_PHONES],
            'extra_phones.*' => ['bail', 'required', 'string', new BangladeshiPhone, 'distinct', 'different:phone'],
            'email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'office_hours' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'extra_phones.max' => 'You can add at most :max more phone numbers.',
            'extra_phones.*.required' => 'Enter a phone number or remove this row.',
            'extra_phones.*.distinct' => 'This phone number is already in the list.',
            'extra_phones.*.different' => 'This is already the main phone number.',
        ];
    }
}
