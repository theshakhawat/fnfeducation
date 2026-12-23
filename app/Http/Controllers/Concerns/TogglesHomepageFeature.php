<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Concerns\FeaturedOnHomepage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Adds a record to, or removes it from, its homepage section (see FeaturedOnHomepage).
 */
trait TogglesHomepageFeature
{
    /**
     * @param  Model&FeaturedOnHomepage  $record
     */
    protected function toggleHomepageFeature(Model $record, string $plural): RedirectResponse
    {
        if ($record->is_featured) {
            $record->update(['is_featured' => false]);

            return back()->with('success', "{$record->featuredLabel()} was removed from the homepage.");
        }

        if ($record::featuredLimitReached()) {
            return back()->with('error', 'The homepage already shows '.$record::MAX_FEATURED." {$plural}. Remove one before adding another.");
        }

        $record->update(['is_featured' => true, 'featured_order' => $record::nextFeaturedOrder()]);

        return back()->with('success', $record->is_active
            ? "{$record->featuredLabel()} is now shown on the homepage."
            : "{$record->featuredLabel()} was added to the homepage. It will appear once it is active.");
    }

    /**
     * @param  class-string<Model>  $model
     * @return array{featuredCount: int, maxFeatured: int}
     */
    protected function featuredInfo(string $model): array
    {
        return [
            'featuredCount' => $model::featuredCount(),
            'maxFeatured' => $model::MAX_FEATURED,
        ];
    }
}
