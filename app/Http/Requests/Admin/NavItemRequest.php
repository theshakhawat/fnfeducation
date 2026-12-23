<?php

namespace App\Http\Requests\Admin;

use App\Rules\SafeLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NavItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => trim((string) $this->input('label')),
            'url' => trim((string) $this->input('url')),
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
            'open_in_new_tab' => $this->boolean('open_in_new_tab'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:500', new SafeLink],
            'open_in_new_tab' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:65000'],
            'is_active' => ['boolean'],
        ];
    }
}
