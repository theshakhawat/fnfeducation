<?php

namespace App\Http\Requests\Admin;

use App\Enums\CourseLevel;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CourseRequest extends FormRequest
{
    /**
     * @var array<int, string>
     */
    public const INTAKE_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('title', '')),
            'currency' => Str::upper((string) $this->input('currency', 'USD')),
            'intakes' => array_values(array_filter((array) $this->input('intakes', []))),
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
            'university_id' => ['required', 'integer', 'exists:universities,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('courses', 'slug')->ignore($this->route('course'))],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'duration' => ['nullable', 'string', 'max:50'],
            'tuition_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'intakes' => ['array'],
            'intakes.*' => ['string', Rule::in(self::INTAKE_MONTHS)],
            'ielts_score' => ['nullable', 'numeric', 'min:0', 'max:9'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'featured_order' => ['integer', 'min:0', 'max:65000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['university_id' => 'university', 'ielts_score' => 'IELTS score'];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Course|null $course */
                $course = $this->route('course');

                if ($this->boolean('is_featured') && ! $course?->is_featured && Course::featuredLimitReached()) {
                    $validator->errors()->add('is_featured', 'The homepage already shows '.Course::MAX_FEATURED.' courses. Remove one before adding another.');
                }
            },
        ];
    }
}
