<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Course;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Models\University;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Live search for the admin top bar: bookings, messages and website content.
 */
class SearchController extends Controller
{
    private const PER_GROUP = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $term = Str::of((string) $request->query('q'))->squish()->limit(100, '')->toString();

        if (mb_strlen($term) < 2) {
            return response()->json(['query' => $term, 'groups' => []]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $groups = [
            [
                'key' => 'consultations',
                'label' => 'Bookings',
                'all_url' => '/admin/consultations?'.http_build_query(['search' => $term]),
                'items' => Consultation::query()
                    ->with('country:id,name')
                    ->where(fn ($q) => $q->where('full_name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like))
                    ->latest()->limit(self::PER_GROUP)->get()
                    ->map(fn (Consultation $c): array => [
                        'title' => $c->full_name,
                        'subtitle' => collect([$c->phone, $c->country?->name, $c->preferred_date->format('j M Y'), $c->status->label()])->filter()->implode(' · '),
                        'url' => "/admin/consultations/{$c->id}",
                    ]),
            ],
            [
                'key' => 'messages',
                'label' => 'Messages',
                'all_url' => '/admin/messages?'.http_build_query(['search' => $term]),
                'items' => ContactMessage::query()
                    ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)->orWhere('subject', 'like', $like))
                    ->latest()->limit(self::PER_GROUP)->get()
                    ->map(fn (ContactMessage $m): array => [
                        'title' => $m->subject,
                        'subtitle' => "{$m->name} · {$m->phone}".($m->read_at ? '' : ' · New'),
                        'url' => "/admin/messages/{$m->id}",
                    ]),
            ],
            [
                'key' => 'countries',
                'label' => 'Countries',
                'all_url' => '/admin/countries?'.http_build_query(['search' => $term]),
                'items' => Country::query()
                    ->where('name', 'like', $like)
                    ->orderBy('name')->limit(self::PER_GROUP)->get(['id', 'name', 'code'])
                    ->map(fn (Country $c): array => ['title' => $c->name, 'subtitle' => $c->code, 'url' => "/admin/countries/{$c->id}/edit"]),
            ],
            [
                'key' => 'universities',
                'label' => 'Universities',
                'all_url' => '/admin/universities?'.http_build_query(['search' => $term]),
                'items' => University::query()
                    ->with('country:id,name')
                    ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('city', 'like', $like))
                    ->orderBy('name')->limit(self::PER_GROUP)->get(['id', 'name', 'city', 'country_id'])
                    ->map(fn (University $u): array => [
                        'title' => $u->name,
                        'subtitle' => collect([$u->city, $u->country?->name])->filter()->implode(', '),
                        'url' => "/admin/universities/{$u->id}/edit",
                    ]),
            ],
            [
                'key' => 'courses',
                'label' => 'Courses',
                'all_url' => '/admin/courses?'.http_build_query(['search' => $term]),
                'items' => Course::query()
                    ->with('university:id,name')
                    ->where('title', 'like', $like)
                    ->orderBy('title')->limit(self::PER_GROUP)->get(['id', 'title', 'level', 'university_id'])
                    ->map(fn (Course $c): array => [
                        'title' => $c->title,
                        'subtitle' => collect([$c->level?->label(), $c->university?->name])->filter()->implode(' · '),
                        'url' => "/admin/courses/{$c->id}/edit",
                    ]),
            ],
            [
                'key' => 'stories',
                'label' => 'Success stories',
                'all_url' => '/admin/success-stories?'.http_build_query(['search' => $term]),
                'items' => SuccessStory::query()
                    ->where(fn ($q) => $q->where('student_name', 'like', $like)->orWhere('university', 'like', $like)->orWhere('program', 'like', $like))
                    ->orderBy('student_name')->limit(self::PER_GROUP)->get(['id', 'student_name', 'university', 'program'])
                    ->map(fn (SuccessStory $s): array => [
                        'title' => $s->student_name,
                        'subtitle' => collect([$s->program, $s->university])->filter()->implode(' · '),
                        'url' => "/admin/success-stories/{$s->id}/edit",
                    ]),
            ],
            [
                'key' => 'services',
                'label' => 'Services',
                'all_url' => '/admin/services?'.http_build_query(['search' => $term]),
                'items' => Service::query()
                    ->where('title', 'like', $like)
                    ->orderBy('title')->limit(self::PER_GROUP)->get(['id', 'title'])
                    ->map(fn (Service $s): array => ['title' => $s->title, 'subtitle' => null, 'url' => "/admin/services/{$s->id}/edit"]),
            ],
            [
                'key' => 'admins',
                'label' => 'Admins',
                'all_url' => '/admin/users?'.http_build_query(['search' => $term]),
                'items' => User::query()
                    ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orderBy('name')->limit(self::PER_GROUP)->get(['id', 'name', 'email'])
                    ->map(fn (User $u): array => ['title' => $u->name, 'subtitle' => $u->email, 'url' => "/admin/users/{$u->id}/edit"]),
            ],
        ];

        return response()->json([
            'query' => $term,
            'groups' => collect($groups)->filter(fn (array $group): bool => $group['items']->isNotEmpty())->values(),
        ]);
    }
}
