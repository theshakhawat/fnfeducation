<?php

namespace App\Models;

use App\Models\Concerns\FeaturedOnHomepage;
use Database\Factories\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'slug', 'code', 'flag', 'cover_image', 'description', 'is_active', 'is_featured', 'featured_order'])]
#[Appends(['flag_url', 'cover_image_url'])]
class Country extends Model
{
    /** @use HasFactory<CountryFactory> */
    use FeaturedOnHomepage, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<University, $this>
     */
    public function universities(): HasMany
    {
        return $this->hasMany(University::class);
    }

    protected function flagUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->flag ? Storage::disk('public')->url($this->flag) : null);
    }

    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null);
    }

    /**
     * Only records that are visible on the public website.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return HasMany<SuccessStory, $this>
     */
    public function successStories(): HasMany
    {
        return $this->hasMany(SuccessStory::class);
    }
}
