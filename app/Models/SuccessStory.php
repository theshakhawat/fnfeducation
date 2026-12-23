<?php

namespace App\Models;

use App\Models\Concerns\FeaturedOnHomepage;
use Database\Factories\SuccessStoryFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'student_name', 'slug', 'country_id', 'university_id', 'course_id', 'university', 'program', 'intake', 'headline', 'story',
    'photo', 'gallery', 'video', 'video_url', 'is_featured', 'featured_order', 'is_active', 'sort_order',
])]
#[Appends(['photo_url', 'gallery_urls', 'video_file_url', 'video_embed_url'])]
class SuccessStory extends Model
{
    /** @use HasFactory<SuccessStoryFactory> */
    use FeaturedOnHomepage, HasFactory;

    /** Maximum number of extra photos per story. */
    public const MAX_GALLERY = 8;

    protected static function booted(): void
    {
        static::saving(function (SuccessStory $story): void {
            if (! $story->slug) {
                $story->slug = static::uniqueSlug($story->student_name, $story->id);
            }
        });
    }

    /**
     * Build a URL slug from the student's name that no other story uses.
     */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'story';
        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-".$suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Country, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * @return BelongsTo<University, $this>
     */
    public function universityRecord(): BelongsTo
    {
        return $this->belongsTo(University::class, 'university_id');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Featured first, then by display order, newest last.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id');
    }

    /**
     * Every file this story keeps on the public disk.
     *
     * @return array<int, string>
     */
    public function storedFiles(): array
    {
        return array_values(array_filter([$this->photo, $this->video, ...($this->gallery ?? [])]));
    }

    /**
     * Turn a YouTube or Vimeo link into an embeddable player URL.
     */
    public static function embedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $matches)) {
            return "https://www.youtube-nocookie.com/embed/{$matches[1]}";
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $matches)) {
            return "https://player.vimeo.com/video/{$matches[1]}";
        }

        return null;
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photo ? Storage::disk('public')->url($this->photo) : null);
    }

    protected function galleryUrls(): Attribute
    {
        return Attribute::get(fn (): array => array_map(
            fn (string $path): array => ['path' => $path, 'url' => Storage::disk('public')->url($path)],
            $this->gallery ?? [],
        ));
    }

    protected function videoFileUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->video ? Storage::disk('public')->url($this->video) : null);
    }

    protected function videoEmbedUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => self::embedUrl($this->video_url));
    }

    public function featuredLabelColumn(): string
    {
        return 'student_name';
    }
}
