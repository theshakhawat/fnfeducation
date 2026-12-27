<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Enums\LanguageTest;
use App\Http\Requests\StoreConsultationRequest;
use App\Models\Consultation;
use App\Models\Country;
use App\Notifications\AdminNotifier;
use App\Notifications\NewConsultationBooked;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConsultationController extends Controller
{
    public function create(Request $request): Response
    {
        $course = StoreConsultationRequest::bookableCourse($request->query('course'));

        $today = StoreConsultationRequest::today();

        return Inertia::render('BookConsultation', [
            'countries' => Country::active()->orderBy('name')->get(['id', 'name', 'code'])->makeHidden(['flag_url', 'cover_image_url']),
            'levels' => CourseLevel::options(),
            'languageTests' => LanguageTest::options(),
            'educationLevels' => Consultation::EDUCATION_LEVELS,
            'timeSlots' => Consultation::timeSlots(),
            'selectedCourse' => $course ? [
                'id' => $course->id,
                'title' => $course->title,
                'level' => $course->level->value,
                'level_label' => $course->level->label(),
                'university' => $course->university->name,
                'city' => $course->university->city,
                'country' => $course->university->country->only(['id', 'name', 'code']),
            ] : null,
            'schedule' => [
                'today' => $today->toDateString(),
                'maxDate' => $today->addDays(config('site.consultation.max_days_ahead'))->toDateString(),
                'closedDays' => config('site.consultation.closed_days'),
                'now' => now(config('site.consultation.timezone'))->format('H:i'),
            ],
        ]);
    }

    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        $consultation = Consultation::create($request->safe()->except('has_language_test'));

        $consultation->load(['country:id,name', 'course:id,title,university_id', 'course.university:id,name']);

        AdminNotifier::send(new NewConsultationBooked($consultation), 'bookings');

        return redirect()->route('consultation.thanks')->with('booking', [
            'reference' => $consultation->reference(),
            'email' => $consultation->email,
            'full_name' => $consultation->full_name,
            'phone' => $consultation->phone,
            'country' => $consultation->country?->name,
            'course' => $consultation->course ? "{$consultation->course->title} — {$consultation->course->university->name}" : null,
            'date' => $consultation->preferred_date->format('l, j F Y'),
            'time' => date('g:i A', strtotime($consultation->preferred_time)),
        ]);
    }

    public function thanks(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('booking')) {
            return redirect()->route('consultation.create');
        }

        return Inertia::render('BookConsultationThanks', [
            'booking' => $request->session()->get('booking'),
        ]);
    }
}
