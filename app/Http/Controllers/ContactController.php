<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Setting;
use App\Notifications\AdminNotifier;
use App\Notifications\NewContactMessage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Contact', [
            'page' => Setting::block('contact_page'),
            'destinations' => Country::active()->orderBy('name')->limit(6)->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $contactMessage = ContactMessage::create($request->validated());

        AdminNotifier::send(new NewContactMessage($contactMessage), 'messages');

        return back()->with('success', Setting::block('contact_page')['success_message']);
    }
}
