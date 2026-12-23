<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeSectionRequest;
use App\Models\Country;
use App\Models\Setting;
use App\Models\University;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HomeSectionController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/HomeSections/Edit', [
            'sections' => Setting::homeSections(),
            'featured' => [
                'destinations' => ['count' => Country::featuredCount(), 'max' => Country::MAX_FEATURED, 'href' => '/admin/countries?status=featured'],
                'universities' => ['count' => University::featuredCount(), 'max' => University::MAX_FEATURED, 'href' => '/admin/universities?status=featured'],
            ],
        ]);
    }

    public function update(HomeSectionRequest $request): RedirectResponse
    {
        Setting::saveMany(['home_sections' => $request->sections()]);

        return redirect()->route('admin.home-sections.edit')->with('success', 'Homepage sections saved.');
    }
}
