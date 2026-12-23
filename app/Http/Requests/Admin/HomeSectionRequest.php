<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HomeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $sections = [];

        foreach (array_keys(Setting::HOME_SECTIONS) as $key) {
            $section = (array) $this->input("sections.{$key}", []);
            $section['enabled'] = filter_var($section['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $sections[$key] = $section;
        }

        $this->merge(['sections' => $sections]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = ['sections' => ['required', 'array']];

        foreach (Setting::HOME_SECTIONS as $key => $defaults) {
            $rules["sections.{$key}.enabled"] = ['boolean'];

            if (array_key_exists('title', $defaults)) {
                $rules["sections.{$key}.eyebrow"] = ['nullable', 'string', 'max:60'];
                $rules["sections.{$key}.title"] = ["required_if:sections.{$key}.enabled,true", 'nullable', 'string', 'max:120'];
                $rules["sections.{$key}.text"] = ['nullable', 'string', 'max:300'];
            }

            if (array_key_exists('limit', $defaults)) {
                $rules["sections.{$key}.limit"] = ['required', 'integer', 'min:1', "max:{$defaults['max_limit']}"];
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (Setting::HOME_SECTIONS as $key => $defaults) {
            $attributes["sections.{$key}.title"] = "{$defaults['label']} title";
            $attributes["sections.{$key}.limit"] = "{$defaults['label']} count";
        }

        return $attributes;
    }

    /**
     * The validated sections, keeping only the options each section has.
     *
     * @return array<string, array<string, mixed>>
     */
    public function sections(): array
    {
        $validated = $this->validated('sections');
        $sections = [];

        foreach (Setting::HOME_SECTIONS as $key => $defaults) {
            $editable = array_diff_key($defaults, array_flip(['label', 'max_limit']));
            $sections[$key] = array_intersect_key($validated[$key] ?? [], $editable);
        }

        return $sections;
    }
}
