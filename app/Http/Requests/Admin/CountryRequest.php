<?php

namespace App\Http\Requests\Admin;

use App\Models\Country;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CountryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('name', '')),
            'code' => $this->filled('code') ? Str::upper($this->input('code')) : null,
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'featured_order' => $this->filled('featured_order') ? $this->input('featured_order') : 0,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('countries', 'slug')->ignore($this->route('country'))],
            'code' => ['nullable', 'string', 'alpha', 'max:3'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'featured_order' => ['integer', 'min:0', 'max:65000'],
            'flag' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Country|null $country */
                $country = $this->route('country');

                if ($this->boolean('is_featured') && ! $country?->is_featured && Country::featuredLimitReached()) {
                    $validator->errors()->add('is_featured', 'The homepage already shows '.Country::MAX_FEATURED.' countries. Remove one before adding another.');
                }
            },
        ];
    }
}
