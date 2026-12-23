<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\University;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UniversityPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->input('search')),
            'country' => $request->integer('country') ?: null,
        ];

        $activeUniversities = fn (Builder $query) => $query->where('is_active', true);

        $universities = University::active()
            ->whereHas('country', fn (Builder $query) => $query->where('is_active', true))
            ->with('country:id,name,code,flag,cover_image')
            ->withCount(['courses' => fn (Builder $query) => $query->where('is_active', true)])
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")))
            ->when($filters['country'], fn (Builder $query, int $country) => $query->where('country_id', $country))
            ->orderByRaw('world_ranking is null, world_ranking asc')
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return Inertia::render('Universities', [
            'universities' => $universities,
            'countries' => Country::active()
                ->whereHas('universities', $activeUniversities)
                ->withCount(['universities' => $activeUniversities])
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'flag']),
            'filters' => $filters,
            'destinations' => Country::active()->orderBy('name')->limit(6)->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
        ]);
    }
}
