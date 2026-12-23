<?php

namespace App\Http\Middleware;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\NavItem;
use App\Models\Setting;
use App\Models\SocialLink;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => fn () => Setting::general()['site_name'],
            'site' => [
                ...config('site'),
                ...Setting::shared(),
                'general' => fn () => collect(Setting::general())
                    ->only(['site_name', 'site_tagline', 'logo_url', 'logo_show_name', 'favicon_url', 'title_separator', 'meta_description', 'og_image_url'])
                    ->all(),
                'navigation' => fn () => NavItem::active()->ordered()->get(['id', 'label', 'url', 'open_in_new_tab']),
                'blocks' => fn () => Setting::sharedBlocks(),
                'social' => fn () => SocialLink::active()->ordered()->get(['id', 'platform', 'url']),
                'assets' => fn () => collect(['campus' => 'campus.jpg', 'students' => 'students.jpg', 'graduates' => 'graduates.jpg'])
                    ->map(fn (string $file) => Storage::disk('public')->url("site/{$file}"))
                    ->put('logo', Setting::general()['logo_url']),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ] : null,
            ],
            'admin' => fn () => $user ? [
                'pendingConsultations' => Consultation::where('status', ConsultationStatus::Pending)->count(),
                'unreadMessages' => ContactMessage::unread()->count(),
                'notifications' => [
                    'unread' => $user->unreadNotifications()->count(),
                    'latest' => $user->notifications()->limit(6)->get()->map(fn (DatabaseNotification $notification): array => $user->presentNotification($notification)),
                ],
            ] : null,
            'flash' => [
                'success' => fn () => $request->hasSession() ? $request->session()->get('success') : null,
                'error' => fn () => $request->hasSession() ? $request->session()->get('error') : null,
            ],
        ];
    }
}
