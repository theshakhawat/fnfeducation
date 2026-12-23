<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HeaderButtonRequest;
use App\Http\Requests\Admin\NavItemRequest;
use App\Models\NavItem;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NavItemController extends Controller
{
    public function index(): Response
    {
        $settings = Setting::values();

        return Inertia::render('Admin/Navbar/Index', [
            'items' => NavItem::ordered()->get(),
            'pages' => collect(NavItem::PAGES)->map(fn (string $label, string $url): array => ['value' => $url, 'label' => "{$label} ({$url})"])->values(),
            'nextSortOrder' => (int) NavItem::max('sort_order') + 10,
            'button' => [
                'header_button_enabled' => $settings['header_button_enabled'],
                'header_button_label' => $settings['header_button_label'],
                'header_button_url' => $settings['header_button_url'],
            ],
        ]);
    }

    public function store(NavItemRequest $request): RedirectResponse
    {
        NavItem::create($request->validated());

        return redirect()->route('admin.navbar.index')->with('success', 'Menu link added successfully.');
    }

    public function update(NavItemRequest $request, NavItem $navItem): RedirectResponse
    {
        $navItem->update($request->validated());

        return redirect()->route('admin.navbar.index')->with('success', 'Menu link updated successfully.');
    }

    public function destroy(NavItem $navItem): RedirectResponse
    {
        $navItem->delete();

        return redirect()->route('admin.navbar.index')->with('success', 'Menu link deleted successfully.');
    }

    public function updateButton(HeaderButtonRequest $request): RedirectResponse
    {
        Setting::saveMany($request->validated());

        return redirect()->route('admin.navbar.index')->with('success', 'Header button saved.');
    }
}
