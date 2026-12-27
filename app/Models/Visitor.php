<?php

namespace App\Models;

use App\Enums\DeviceType;
use Database\Factories\VisitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One browser that opened the public website, recognised by its cookie.
 */
#[Fillable([
    'visitor_key', 'user_id', 'ip', 'country_code', 'country', 'region', 'city', 'isp', 'device', 'os', 'browser',
    'user_agent', 'referrer', 'landing_page', 'last_page', 'page_views', 'located_at', 'first_seen_at', 'last_seen_at',
])]
class Visitor extends Model
{
    /** @use HasFactory<VisitorFactory> */
    use HasFactory, MassPrunable;

    /**
     * A visitor counts as online this long after opening a page.
     */
    public const ONLINE_MINUTES = 5;

    /**
     * Columns the admin's search looks in.
     *
     * @var list<string>
     */
    private const SEARCHABLE = ['ip', 'country', 'city', 'isp', 'last_page', 'landing_page', 'browser', 'os', 'referrer'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'device' => DeviceType::class,
            'page_views' => 'integer',
            'located_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pages opened. Not named "pageViews", which would clash with the page_views count.
     *
     * @return HasMany<PageView, $this>
     */
    public function views(): HasMany
    {
        return $this->hasMany(PageView::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function online(Builder $query): void
    {
        $query->where('last_seen_at', '>=', now()->subMinutes(self::ONLINE_MINUTES));
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->whereAny(self::SEARCHABLE, 'like', "%{$term}%");
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at->gte(now()->subMinutes(self::ONLINE_MINUTES));
    }

    /**
     * Visitors the daily "model:prune" task deletes; their page views go with them.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('last_seen_at', '<', now()->subMonthsNoOverflow(max(1, config('visitors.keep_months'))));
    }
}
