<?php

namespace App\Http\Requests;

use App\Enums\CourseLevel;
use App\Models\Consultation;
use App\Models\Course;
use App\Rules\BangladeshiPhone;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'phone' => BangladeshiPhone::clean($this->input('phone')),
            'email' => $this->filled('email') ? trim((string) $this->input('email')) : null,
            'has_ielts' => $this->boolean('has_ielts'),
        ]);

        // A course chosen with "Book now" decides the destination and study level.
        if ($course = self::bookableCourse($this->input('course_id'))) {
            $this->merge([
                'country_id' => $course->university->country_id,
                'study_level' => $course->level->value,
            ]);
        }
    }

    /**
     * An active course at an active university in an active country, or null.
     */
    public static function bookableCourse(mixed $id): ?Course
    {
        if (! is_numeric($id)) {
            return null;
        }

        return Course::active()
            ->whereHas('university', fn (Builder $query) => $query->where('is_active', true)
                ->whereHas('country', fn (Builder $q) => $q->where('is_active', true)))
            ->with(['university:id,name,city,country_id', 'university.country:id,name,code'])
            ->find((int) $id);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $today = self::today();

        return [
            'course_id' => ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! self::bookableCourse($value)) {
                    $fail('This course is no longer available.');
                }
            }],
            'full_name' => ['required', 'string', 'min:3', 'max:255'],
            'phone' => ['required', 'string', new BangladeshiPhone],
            'email' => ['nullable', 'email', 'max:255'],
            'country_id' => ['required', 'integer', Rule::exists('countries', 'id')->where('is_active', true)],
            'study_level' => ['required', Rule::enum(CourseLevel::class)],
            'last_education' => ['required', Rule::in(Consultation::EDUCATION_LEVELS)],
            'result' => ['required', 'string', 'max:50'],
            'has_ielts' => ['required', 'boolean'],
            'ielts_score' => ['exclude_unless:has_ielts,true', 'required', 'numeric', 'min:0', 'max:9', 'multiple_of:0.5'],
            'preferred_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today->addDays(config('site.consultation.max_days_ahead'))->toDateString(),
            ],
            'preferred_time' => ['required', Rule::in(Consultation::timeSlots())],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['preferred_date', 'preferred_time'])) {
                    return;
                }

                $timezone = config('site.consultation.timezone');
                $date = CarbonImmutable::createFromFormat('Y-m-d', $this->input('preferred_date'), $timezone);

                if (in_array($date->isoWeekday(), config('site.consultation.closed_days'), true)) {
                    $validator->errors()->add('preferred_date', 'Our office is closed on '.$date->format('l').'s. Please choose another day.');

                    return;
                }

                $slot = CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('preferred_date').' '.$this->input('preferred_time'), $timezone);

                if ($slot->lte(CarbonImmutable::now($timezone))) {
                    $validator->errors()->add('preferred_time', 'This time has already passed. Please choose a later time.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'phone' => 'WhatsApp number',
            'country_id' => 'country',
            'study_level' => 'study level',
            'last_education' => 'last education',
            'ielts_score' => 'IELTS score',
            'preferred_date' => 'date',
            'preferred_time' => 'time',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ielts_score.multiple_of' => 'IELTS scores go in steps of 0.5 (e.g. 6.0, 6.5).',
        ];
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('site.consultation.timezone'))->startOfDay();
    }
}
