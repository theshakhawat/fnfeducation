<?php

namespace App\Http\Requests\Admin;

use App\Enums\CourseLevel;
use App\Enums\LanguageTest;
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
            'language_tests' => $this->cleanLanguageTests(),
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
            'language_tests' => ['array', 'max:10'],
            'language_tests.*' => ['array:test,name,score'],
            'language_tests.*.test' => ['required', Rule::enum(LanguageTest::class)],
            'language_tests.*.name' => ['nullable', 'string', 'max:60', 'required_if:language_tests.*.test,'.LanguageTest::Other->value],
            'language_tests.*.score' => ['nullable', 'string', 'max:20'],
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
        return ['university_id' => 'university', 'language_tests' => 'language tests', 'language_tests.*.test' => 'test', 'language_tests.*.name' => 'test name', 'language_tests.*.score' => 'score'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['language_tests.*.name.required_if' => 'Write the name of the test.'];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            $this->checkLanguageTests(...),
            function (Validator $validator): void {
                /** @var Course|null $course */
                $course = $this->route('course');

                if ($this->boolean('is_featured') && ! $course?->is_featured && Course::featuredLimitReached()) {
                    $validator->errors()->add('is_featured', 'The homepage already shows '.Course::MAX_FEATURED.' courses. Remove one before adding another.');
                }
            },
        ];
    }

    /**
     * Scores are stored as text, because some tests use levels such as "B2". Only "Other" keeps a name.
     */
    private function cleanLanguageTests(): mixed
    {
        $tests = $this->input('language_tests') ?? [];

        if (! is_array($tests)) {
            return $tests;
        }

        return array_map(fn (mixed $item): mixed => is_array($item) ? [
            'test' => $item['test'] ?? null,
            'name' => ($item['test'] ?? null) === LanguageTest::Other->value ? ($item['name'] ?? null) : null,
            'score' => is_numeric($item['score'] ?? null) ? (string) $item['score'] : ($item['score'] ?? null),
        ] : $item, array_values($tests));
    }

    /**
     * Each test is listed once, with a score that exists for that test.
     */
    private function checkLanguageTests(Validator $validator): void
    {
        if ($validator->errors()->has('language_tests') || $validator->errors()->has('language_tests.*')) {
            return;
        }

        $seen = [];

        foreach ($this->input('language_tests') as $index => $item) {
            $test = LanguageTest::from($item['test']);
            $key = $test === LanguageTest::Other ? Str::lower($item['name']) : $test->value;

            if (in_array($key, $seen, true)) {
                $validator->errors()->add("language_tests.{$index}.test", 'This test is already in the list.');
            }

            if (filled($item['score']) && ($error = $test->scoreError($item['score'])) !== null) {
                $validator->errors()->add("language_tests.{$index}.score", $error);
            }

            $seen[] = $key;
        }
    }
}
