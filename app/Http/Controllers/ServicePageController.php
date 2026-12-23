<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Service;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

class ServicePageController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Services', [
            'page' => Setting::block('services_page'),
            'services' => Service::active()->ordered()->get(),
            'destinations' => Country::active()->orderBy('name')->limit(6)->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
        ]);
    }
}
