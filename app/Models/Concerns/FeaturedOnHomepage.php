<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Records an admin can pick ("feature") for a homepage section, in their own order.
 * Needs "is_featured" and "featured_order" columns.
 */
trait FeaturedOnHomepage
{
    /**
     * The most records one homepage section shows.
     */
    public const MAX_FEATURED = 8;

    public function initializeFeaturedOnHomepage(): void
    {
        $this->mergeCasts(['is_featured' => 'boolean', 'featured_order' => 'integer']);
    }

    /**
     * Featured records, in their homepage order.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('is_featured', true)->orderBy('featured_order')->orderBy($this->featuredLabelColumn());
    }

    /**
     * The column holding the record's display name.
     */
    public function featuredLabelColumn(): string
    {
        return 'name';
    }

    public function featuredLabel(): string
    {
        return (string) $this->getAttribute($this->featuredLabelColumn());
    }

    public static function featuredCount(): int
    {
        return static::query()->where('is_featured', true)->count();
    }

    public static function featuredLimitReached(): bool
    {
        return static::featuredCount() >= self::MAX_FEATURED;
    }

    public static function nextFeaturedOrder(): int
    {
        return (int) static::query()->where('is_featured', true)->max('featured_order') + 10;
    }
}
