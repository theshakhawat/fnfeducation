<?php

namespace Tests\Feature;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookConsultationTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 21 December 2026, 12:00 in Dhaka.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Dhaka'));
        $this->country = Country::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'full_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'email' => '',
            'country_id' => $this->country->id,
            'study_level' => 'master',
            'last_education' => "Bachelor's",
            'result' => 'CGPA 3.50',
            'has_language_test' => true,
            'language_test' => 'ielts',
            'language_test_score' => '6.5',
            'preferred_date' => '2026-12-22',
            'preferred_time' => '11:00',
            ...$overrides,
        ];
    }

    public function test_booking_page_renders_with_active_countries_and_schedule(): void
    {
        Country::factory()->inactive()->create();

        $this->get('/book-consultation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookConsultation')
                ->has('countries', 1)
                ->where('schedule.today', '2026-12-21')
                ->where('schedule.closedDays', [5])
                ->where('timeSlots.0', '10:00')
                ->where('selectedCourse', null));
    }

    public function test_book_now_preselects_the_course_country_and_level(): void
    {
        $course = Course::factory()->for(University::factory()->for($this->country))->create(['level' => 'bachelor', 'title' => 'BSc Computing']);

        $this->get("/book-consultation?course={$course->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedCourse.id', $course->id)
                ->where('selectedCourse.title', 'BSc Computing')
                ->where('selectedCourse.level', 'bachelor')
                ->where('selectedCourse.country.id', $this->country->id));

        $inactive = Course::factory()->create(['is_active' => false]);
        $this->get("/book-consultation?course={$inactive->id}")
            ->assertInertia(fn (Assert $page) => $page->where('selectedCourse', null));
    }

    public function test_booking_with_a_course_uses_its_country_and_level(): void
    {
        $course = Course::factory()->for(University::factory()->for($this->country))->create(['level' => 'phd']);
        $otherCountry = Country::factory()->create();

        $this->post('/book-consultation', $this->validPayload([
            'course_id' => $course->id,
            'country_id' => $otherCountry->id,
            'study_level' => 'bachelor',
        ]))->assertSessionHasNoErrors()->assertSessionHas('booking.course');

        $consultation = Consultation::sole();
        $this->assertSame($course->id, $consultation->course_id);
        $this->assertSame($this->country->id, $consultation->country_id);
        $this->assertSame('phd', $consultation->study_level->value);
    }

    public function test_unavailable_course_is_rejected(): void
    {
        $course = Course::factory()->create(['is_active' => false]);

        $this->post('/book-consultation', $this->validPayload(['course_id' => $course->id]))
            ->assertSessionHasErrors('course_id');
    }

    public function test_guest_can_book_a_consultation(): void
    {
        $this->post('/book-consultation', $this->validPayload())
            ->assertRedirect('/book-consultation/thank-you')
            ->assertSessionHas('booking.full_name', 'Rahim Uddin');

        $consultation = Consultation::sole();
        $this->assertNull($consultation->course_id);
        $this->assertNull($consultation->email);
        $this->assertSame('IELTS 6.5', $consultation->language_test_result);
        $this->assertSame('2026-12-22', $consultation->preferred_date->toDateString());
        $this->assertSame(ConsultationStatus::Pending, $consultation->status);
    }

    public function test_active_admins_are_notified_about_a_new_booking(): void
    {
        $admin = User::factory()->create();
        $blockedAdmin = User::factory()->inactive()->create();

        $this->post('/book-consultation', $this->validPayload())->assertRedirect('/book-consultation/thank-you');

        $consultation = Consultation::sole();
        $notification = $admin->notifications()->sole();
        $this->assertSame('consultation', $notification->data['type']);
        $this->assertSame('New booking from Rahim Uddin', $notification->data['title']);
        $this->assertSame("/admin/consultations/{$consultation->id}", $notification->data['url']);
        $this->assertSame(0, $blockedAdmin->notifications()->count());
    }

    public function test_one_booking_a_minute_and_five_a_day_are_allowed_per_ip(): void
    {
        $this->from('/book-consultation')->post('/book-consultation', $this->validPayload())->assertRedirect('/book-consultation/thank-you');

        $this->from('/book-consultation')->post('/book-consultation', $this->validPayload())
            ->assertRedirect('/book-consultation')
            ->assertSessionHasErrors(['rate_limit' => 'You have sent too many bookings. Please try again in 60 seconds.']);

        foreach (range(2, 5) as $attempt) {
            $this->travel(61)->seconds();
            $this->post('/book-consultation', $this->validPayload())->assertSessionHasNoErrors();
        }

        $this->travel(61)->seconds();
        $this->post('/book-consultation', $this->validPayload())->assertSessionHasErrors('rate_limit');
        $this->assertSame(5, Consultation::count());
    }

    public function test_a_booking_with_mistakes_does_not_use_up_the_limit(): void
    {
        $this->post('/book-consultation', $this->validPayload(['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->post('/book-consultation', $this->validPayload(['phone' => 'abc']))->assertSessionHasErrors('phone');

        $this->post('/book-consultation', $this->validPayload())->assertRedirect('/book-consultation/thank-you');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->post('/book-consultation', [])
            ->assertSessionHasErrors(['full_name', 'phone', 'country_id', 'study_level', 'last_education', 'result', 'preferred_date', 'preferred_time'])
            ->assertSessionDoesntHaveErrors(['email', 'language_test', 'language_test_score']);

        $this->assertDatabaseCount('consultations', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function languageTests(): array
    {
        return [
            'number score' => [['language_test' => 'toefl', 'language_test_score' => 95], 'TOEFL iBT 95'],
            'level' => [['language_test' => 'goethe', 'language_test_score' => 'B1'], 'Goethe-Zertifikat B1'],
            'MOI has no score' => [['language_test' => 'moi', 'language_test_score' => '6.5'], 'MOI certificate'],
            'test not in the list' => [['language_test' => 'other', 'language_test_name' => 'Tisus', 'language_test_score' => 'Pass'], 'Tisus Pass'],
            'name of a listed test is ignored' => [['language_test_name' => 'Fake'], 'IELTS 6.5'],
            'no test taken' => [['has_language_test' => false], 'Not taken'],
        ];
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    #[DataProvider('languageTests')]
    public function test_students_can_book_with_any_language_test(array $answers, string $result): void
    {
        $this->post('/book-consultation', $this->validPayload($answers))->assertSessionHasNoErrors();

        $consultation = Consultation::sole();
        $this->assertSame($result, $consultation->language_test_result);
        if ($result === 'Not taken' || $result === 'MOI certificate') {
            $this->assertNull($consultation->language_test_score);
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidLanguageTests(): array
    {
        return [
            'no test chosen' => [['language_test' => ''], 'language_test', 'Choose the test you have taken.'],
            'unknown test' => [['language_test' => 'sat'], 'language_test', 'The selected language test is invalid.'],
            'no score' => [['language_test_score' => ''], 'language_test_score', 'The score field is required.'],
            'impossible score' => [['language_test_score' => '6.3'], 'language_test_score', 'The IELTS score must be from 1 to 9, in steps of 0.5.'],
            'other test without a name' => [['language_test' => 'other'], 'language_test_name', 'Write the name of your test.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    #[DataProvider('invalidLanguageTests')]
    public function test_incomplete_language_test_answers_are_rejected(array $answers, string $field, string $message): void
    {
        $this->post('/book-consultation', $this->validPayload($answers))->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseEmpty('consultations');
    }

    public function test_a_malformed_language_test_does_not_crash_the_form(): void
    {
        $this->post('/book-consultation', $this->validPayload(['language_test' => ['ielts'], 'language_test_score' => ['6']]))
            ->assertSessionHasErrors(['language_test', 'language_test_score']);
    }

    public function test_invalid_phone_email_and_inactive_country_are_rejected(): void
    {
        $inactive = Country::factory()->inactive()->create();

        $this->post('/book-consultation', $this->validPayload([
            'phone' => 'call me',
            'email' => 'not-an-email',
            'country_id' => $inactive->id,
            'study_level' => 'astronaut',
            'last_education' => 'Kindergarten',
        ]))->assertSessionHasErrors(['phone', 'email', 'country_id', 'study_level', 'last_education']);
    }

    public function test_closed_day_is_rejected(): void
    {
        $this->post('/book-consultation', $this->validPayload(['preferred_date' => '2026-12-25']))
            ->assertSessionHasErrors('preferred_date');
    }

    public function test_past_dates_and_times_are_rejected(): void
    {
        $this->post('/book-consultation', $this->validPayload(['preferred_date' => '2026-12-20']))
            ->assertSessionHasErrors('preferred_date');

        $this->post('/book-consultation', $this->validPayload(['preferred_date' => '2026-12-21', 'preferred_time' => '11:30']))
            ->assertSessionHasErrors('preferred_time');

        $this->post('/book-consultation', $this->validPayload(['preferred_date' => '2026-12-21', 'preferred_time' => '14:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_dates_too_far_ahead_and_invalid_slots_are_rejected(): void
    {
        $this->post('/book-consultation', $this->validPayload(['preferred_date' => '2027-06-01']))
            ->assertSessionHasErrors('preferred_date');

        $this->post('/book-consultation', $this->validPayload(['preferred_time' => '20:00']))
            ->assertSessionHasErrors('preferred_time');
    }

    public function test_thank_you_page_requires_a_booking(): void
    {
        $this->get('/book-consultation/thank-you')->assertRedirect('/book-consultation');

        $this->withSession(['booking' => ['reference' => 'FNF-00001', 'full_name' => 'Rahim Uddin']])
            ->get('/book-consultation/thank-you')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookConsultationThanks')
                ->where('booking.reference', 'FNF-00001'));
    }
}
