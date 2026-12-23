<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Settings/Edit', [
            'settings' => Setting::shared(),
            'maxExtraPhones' => Setting::MAX_EXTRA_PHONES,
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        Setting::saveMany($request->validated());

        return redirect()->route('admin.settings.edit')->with('success', 'Website settings saved.');
    }
}
