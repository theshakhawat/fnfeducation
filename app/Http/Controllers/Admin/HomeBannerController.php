<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeBannerRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeBannerController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/HomeBanner/Edit', [
            'banner' => Setting::hero(),
            'defaultImageUrl' => Storage::disk('public')->url('site/graduates.jpg'),
            'maxPopular' => HomeBannerRequest::MAX_POPULAR,
        ]);
    }

    public function update(HomeBannerRequest $request): RedirectResponse
    {
        $current = Setting::values()['hero_image'];

        if ($request->boolean('remove_hero_image') && ! $request->hasFile('hero_image')) {
            $this->deleteImage($current);
            $current = null;
        }

        Setting::saveMany([
            ...$request->safe()->except(['hero_image', 'remove_hero_image']),
            'hero_image' => $this->storeImage($request, 'hero_image', 'banners', $current),
        ]);

        return redirect()->route('admin.home-banner.edit')->with('success', 'Homepage banner saved.');
    }
}
