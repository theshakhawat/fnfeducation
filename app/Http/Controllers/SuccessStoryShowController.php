<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\SuccessStory;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class SuccessStoryShowController extends Controller
{
    public function __invoke(SuccessStory $successStory): Response
    {
        abort_unless($successStory->is_active, 404);

        $successStory->load('country:id,name,code');

        // Other stories, preferring the same destination.
        $related = SuccessStory::active()
            ->with('country:id,name,code')
            ->whereKeyNot($successStory->id)
            ->when($successStory->country_id, fn (Builder $query) => $query->orderByRaw('country_id = ? desc', [$successStory->country_id]))
            ->ordered()
            ->limit(3)
            ->get();

        return Inertia::render('SuccessStoryShow', [
            'story' => $successStory,
            'related' => $related,
            'destinations' => Country::active()->orderBy('name')->limit(6)->get(['id', 'name'])->makeHidden(['flag_url', 'cover_image_url']),
        ]);
    }
}
