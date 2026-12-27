<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseSearchController extends Controller
{
    /**
     * Public course finder (only active courses at active universities in active countries).
     */
    public function __invoke(Request $request): Response
    {
        $filters = $request->only(['search', 'country', 'level', 'university']);

        $courses = Course::active()
            ->whereHas('university', fn (Builder $query) => $query
                ->where('is_active', true)
                ->whereHas('country', fn (Builder $country) => $country->where('is_active', true)))
            ->with(['university:id,name,city,country_id,logo', 'university.country:id,name,code'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('university', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))))
            ->when($filters['country'] ?? null, fn (Builder $query, $countryId) => $query->whereHas('university', fn (Builder $u) => $u->where('country_id', $countryId)))
            ->when(CourseLevel::tryFrom($filters['level'] ?? ''), fn (Builder $query, CourseLevel $level) => $query->where('level', $level))
            ->when($filters['university'] ?? null, fn (Builder $query, $universityId) => $query->where('university_id', $universityId))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Course $course): Course => $course->append('language_requirements'));

        return Inertia::render('Courses/Index', [
            'courses' => $courses,
            'filters' => $filters,
            'countries' => Country::active()->orderBy('name')->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
            'universities' => University::active()->orderBy('name')->get(['id', 'name'])->makeHidden(['logo_url', 'cover_image_url']),
            'levels' => CourseLevel::options(),
        ]);
    }
}
