<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Course;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SuccessStory;
use App\Models\University;
use Inertia\Inertia;
use Inertia\Response;

class AboutPageController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('About', [
            'page' => Setting::block('about_page'),
            'stats' => [
                'countries' => Country::active()->count(),
                'universities' => University::active()->count(),
                'courses' => Course::active()->count(),
                'stories' => SuccessStory::active()->count(),
            ],
            'destinations' => Country::active()->orderBy('name')->get(['id', 'name', 'code', 'flag']),
            'services' => Service::active()->ordered()->limit(8)->get(['id', 'title', 'icon']),
            'stories' => SuccessStory::active()->with('country:id,name,code')->ordered()->limit(3)->get(),
        ]);
    }
}
