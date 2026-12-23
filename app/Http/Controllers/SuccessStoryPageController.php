<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\SuccessStory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuccessStoryPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $country = $request->integer('country') ?: null;

        $countries = Country::whereHas('successStories', fn (Builder $query) => $query->where('is_active', true))
            ->withCount(['successStories' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return Inertia::render('SuccessStories', [
            'stories' => SuccessStory::active()
                ->with('country:id,name,code')
                ->when($country, fn (Builder $query) => $query->where('country_id', $country))
                ->ordered()
                ->paginate(12)
                ->withQueryString(),
            'countries' => $countries,
            'filters' => ['country' => $country],
            'destinations' => Country::active()->orderBy('name')->limit(6)->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
        ]);
    }
}
