<?php

namespace App\Http\Controllers;

use App\Enums\CourseLevel;
use App\Models\Country;
use App\Models\Course;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SuccessStory;
use App\Models\University;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $sections = Setting::homeSections();
        $shows = fn (string $section): bool => $sections[$section]['enabled'];

        return Inertia::render('Home', [
            'hero' => Setting::hero(),
            'sections' => $sections,
            'whyUs' => $shows('why_us') ? Setting::block('why_us') : null,
            'stats' => [
                'countries' => Country::active()->count(),
                'universities' => University::active()->count(),
                'courses' => Course::active()->count(),
                'stories' => SuccessStory::active()->count(),
            ],
            'destinations' => $shows('destinations') ? Country::active()
                ->featured()
                ->withCount(['universities' => fn (Builder $query) => $query->where('is_active', true)])
                ->limit(Country::MAX_FEATURED)
                ->get(['id', 'name', 'slug', 'code', 'flag', 'cover_image']) : [],
            'universities' => $shows('universities') ? University::active()
                ->featured()
                ->whereHas('country', fn (Builder $query) => $query->where('is_active', true))
                ->with('country:id,name,code')
                ->limit(University::MAX_FEATURED)
                ->get(['id', 'country_id', 'name', 'slug', 'city', 'logo', 'world_ranking']) : [],
            'courses' => $shows('courses') ? Course::active()
                ->featured()
                ->whereHas('university', fn (Builder $query) => $query->where('is_active', true))
                ->with(['university:id,name,city,country_id', 'university.country:id,name,code'])
                ->limit(Course::MAX_FEATURED)
                ->get()
                ->append('language_requirements') : [],
            'stories' => $shows('stories')
                ? SuccessStory::active()->featured()->with('country:id,name,code')->limit(SuccessStory::MAX_FEATURED)->get()
                : [],
            'services' => $shows('services')
                ? Service::active()->ordered()->limit($sections['services']['limit'])->get(['id', 'title', 'slug', 'icon', 'short_description', 'image'])
                : [],
            'footerDestinations' => Country::active()->orderBy('name')->limit(6)->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
            'searchOptions' => [
                'countries' => Country::active()->orderBy('name')->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
                'levels' => CourseLevel::options(),
            ],
        ]);
    }
}
