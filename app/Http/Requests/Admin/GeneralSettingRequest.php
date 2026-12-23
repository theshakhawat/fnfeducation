<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GeneralSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'site_name' => trim((string) $this->input('site_name')),
            'site_tagline' => trim((string) $this->input('site_tagline')),
            'logo_show_name' => $this->boolean('logo_show_name'),
            'meta_description' => trim((string) $this->input('meta_description')),
            'meta_keywords' => collect(explode(',', (string) $this->input('meta_keywords')))->map(fn (string $keyword) => trim($keyword))->filter()->unique()->implode(', '),
            'google_analytics_id' => strtoupper(trim((string) $this->input('google_analytics_id'))),
            ...collect(array_keys(Setting::GENERAL_IMAGES))->mapWithKeys(fn (string $key) => ["remove_{$key}" => $this->boolean("remove_{$key}")])->all(),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:60'],
            'site_tagline' => ['nullable', 'string', 'max:60'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=32,min_height=32'],
            'logo_show_name' => ['boolean'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,webp', 'max:512'],
            'title_separator' => ['required', Rule::in(Setting::TITLE_SEPARATORS)],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=200,min_height=200'],
            'google_analytics_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,15}$/'],
            'remove_logo' => ['boolean'],
            'remove_favicon' => ['boolean'],
            'remove_og_image' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'site_name' => 'website name',
            'site_tagline' => 'tagline',
            'og_image' => 'social share image',
            'google_analytics_id' => 'Google Analytics ID',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'google_analytics_id.regex' => 'Use the Measurement ID from Google Analytics, e.g. G-AB12CD34EF.',
            'favicon.mimes' => 'The favicon must be a PNG, ICO, JPG or WEBP file.',
        ];
    }
}
