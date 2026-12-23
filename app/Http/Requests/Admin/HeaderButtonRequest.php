<?php

namespace App\Http\Requests\Admin;

use App\Rules\SafeLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HeaderButtonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'header_button_enabled' => $this->boolean('header_button_enabled'),
            'header_button_label' => trim((string) $this->input('header_button_label')),
            'header_button_url' => trim((string) $this->input('header_button_url')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'header_button_enabled' => ['boolean'],
            'header_button_label' => ['required', 'string', 'max:40'],
            'header_button_url' => ['required', 'string', 'max:500', new SafeLink],
        ];
    }
}
