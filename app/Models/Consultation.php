<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use App\Enums\CourseLevel;
use App\Enums\LanguageTest;
use Carbon\CarbonImmutable;
use Database\Factories\ConsultationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['full_name', 'phone', 'email', 'country_id', 'course_id', 'study_level', 'last_education', 'result', 'language_test', 'language_test_name', 'language_test_score', 'preferred_date', 'preferred_time', 'status', 'admin_note'])]
class Consultation extends Model
{
    /** @use HasFactory<ConsultationFactory> */
    use HasFactory;

    /**
     * Options for "last completed education".
     *
     * @var array<int, string>
     */
    public const EDUCATION_LEVELS = ['SSC / O-Level', 'HSC / A-Level', 'Diploma', "Bachelor's", "Master's", 'Other'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'study_level' => CourseLevel::class,
            'status' => ConsultationStatus::class,
            'language_test' => LanguageTest::class,
            'preferred_date' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * The course the student picked with "Book now", if any.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The student's language test in words, e.g. "Duolingo 120" or "Not taken".
     *
     * @return Attribute<string, never>
     */
    protected function languageTestResult(): Attribute
    {
        return Attribute::get(fn (): string => $this->language_test?->result($this->language_test_score, $this->language_test_name) ?? 'Not taken');
    }

    /**
     * The booking number shown to students and admins, e.g. "FNF-00042".
     */
    public function reference(): string
    {
        return 'FNF-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Bookable office time slots ("HH:MM"), based on config/site.php.
     *
     * @return array<int, string>
     */
    public static function timeSlots(): array
    {
        $config = config('site.consultation');
        $slot = CarbonImmutable::createFromTimeString($config['opens_at']);
        $closesAt = CarbonImmutable::createFromTimeString($config['closes_at']);
        $slots = [];

        while ($slot->addMinutes($config['slot_minutes'])->lte($closesAt)) {
            $slots[] = $slot->format('H:i');
            $slot = $slot->addMinutes($config['slot_minutes']);
        }

        return $slots;
    }
}
