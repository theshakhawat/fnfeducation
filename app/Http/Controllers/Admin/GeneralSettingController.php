<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GeneralSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GeneralSettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/GeneralSettings/Edit', [
            'settings' => Setting::general(),
            'separators' => Setting::TITLE_SEPARATORS,
        ]);
    }

    public function update(GeneralSettingRequest $request): RedirectResponse
    {
        $current = Setting::general();
        $images = [];

        // Upload a new image, go back to the bundled default, or keep the current one.
        foreach (array_keys(Setting::GENERAL_IMAGES) as $key) {
            $path = $current[$key];

            if ($request->boolean("remove_{$key}") && ! $request->hasFile($key)) {
                $this->deleteImage($path);
                $path = null;
            }

            $images[$key] = $this->storeImage($request, $key, 'branding', $path);
        }

        Setting::saveMany([
            ...$request->safe()->except([...array_keys(Setting::GENERAL_IMAGES), 'remove_logo', 'remove_favicon', 'remove_og_image']),
            ...$images,
        ]);

        return redirect()->route('admin.general-settings.edit')->with('success', 'General settings saved.');
    }
}
