<?php

namespace App\Http\Requests\Admin;

use App\Models\University;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UniversityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('name', '')),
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
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('universities', 'slug')->ignore($this->route('university'))],
            'city' => ['nullable', 'string', 'max:255'],
            'world_ranking' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'featured_order' => ['integer', 'min:0', 'max:65000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['country_id' => 'country'];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var University|null $university */
                $university = $this->route('university');

                if ($this->boolean('is_featured') && ! $university?->is_featured && University::featuredLimitReached()) {
                    $validator->errors()->add('is_featured', 'The homepage already shows '.University::MAX_FEATURED.' universities. Remove one before adding another.');
                }
            },
        ];
    }
}
