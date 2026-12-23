<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HomeBannerRequest extends FormRequest
{
    public const MAX_POPULAR = 8;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $popular = collect((array) $this->input('hero_popular', []))
            ->map(fn (mixed $term): string => trim((string) $term))
            ->filter()
            ->unique(fn (string $term): string => mb_strtolower($term))
            ->values()
            ->all();

        $this->merge([
            'hero_badge_enabled' => $this->boolean('hero_badge_enabled'),
            'hero_search_enabled' => $this->boolean('hero_search_enabled'),
            'hero_popular_enabled' => $this->boolean('hero_popular_enabled'),
            'remove_hero_image' => $this->boolean('remove_hero_image'),
            'hero_popular' => $popular,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_hero_image' => ['boolean'],
            'hero_badge_enabled' => ['boolean'],
            'hero_badge' => ['required_if:hero_badge_enabled,true', 'nullable', 'string', 'max:120'],
            'hero_title' => ['required', 'string', 'max:120'],
            'hero_highlight' => ['nullable', 'string', 'max:60'],
            'hero_subtitle' => ['nullable', 'string', 'max:300'],
            'hero_search_enabled' => ['boolean'],
            'hero_search_title' => ['nullable', 'string', 'max:60'],
            'hero_search_placeholder' => ['nullable', 'string', 'max:60'],
            'hero_popular_enabled' => ['boolean'],
            'hero_popular' => ['array', 'max:'.self::MAX_POPULAR],
            'hero_popular.*' => ['string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hero_badge.required_if' => 'Enter the badge text or turn the badge off.',
            'hero_popular.max' => 'You can show at most '.self::MAX_POPULAR.' popular searches.',
            'hero_popular.*.max' => 'Each popular search may be at most 40 characters.',
        ];
    }
}
