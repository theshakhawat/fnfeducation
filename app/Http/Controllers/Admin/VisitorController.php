<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeviceType;
use App\Http\Controllers\Controller;
use App\Models\PageView;
use App\Models\Visitor;
use App\Support\ReferrerSource;
use App\Support\VisitorStatistics;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who visited the public website: statistics, the visitor list and one visitor's pages.
 */
class VisitorController extends Controller
{
    /**
     * Periods, in days, the charts can show.
     *
     * @var list<int>
     */
    public const RANGES = [7, 30, 90];

    private const DEFAULT_RANGE = 30;

    private const LATEST_PAGES = 100;

    public function index(Request $request, VisitorStatistics $statistics): Response
    {
        $filters = $this->filters($request);
        $range = $filters['range'];

        return Inertia::render('Admin/Visitors/Index', [
            'filters' => $filters,
            'ranges' => self::RANGES,
            'summary' => fn (): array => $statistics->summary(),
            'visitors' => fn (): LengthAwarePaginator => $this->visitors($filters),
            'daily' => Inertia::defer(fn (): array => $statistics->daily($range)),
            'monthly' => Inertia::defer(fn (): array => $statistics->monthly()),
            'devices' => Inertia::defer(fn (): array => $statistics->devices($range)),
            'countries' => Inertia::defer(fn (): array => $statistics->countries($statistics->startOfRange($range))),
            'sources' => Inertia::defer(fn (): array => $statistics->sources($range)),
            'topPages' => Inertia::defer(fn (): array => $statistics->topPages($range)),
        ]);
    }

    public function show(Visitor $visitor): Response
    {
        $visitor->load('user:id,name');

        return Inertia::render('Admin/Visitors/Show', [
            'visitor' => [
                ...$this->present($visitor),
                'region' => $visitor->region,
                'referrer_url' => ReferrerSource::link($visitor->referrer),
                'landing_page' => $visitor->landing_page,
                'user_agent' => $visitor->user_agent,
                'first_seen_at' => $visitor->first_seen_at->toIso8601String(),
                'user' => $visitor->user?->only(['id', 'name']),
            ],
            'pages' => $visitor->views()
                ->latest('viewed_at')
                ->latest('id')
                ->limit(self::LATEST_PAGES)
                ->get()
                ->map(fn (PageView $view): array => [
                    'id' => $view->id,
                    'path' => $view->path,
                    'viewed_at' => $view->viewed_at->toIso8601String(),
                    'time' => $view->viewed_at->diffForHumans(),
                ]),
        ]);
    }

    /**
     * Clear the whole log. The database deletes the page views with their visitors.
     */
    public function destroyAll(): RedirectResponse
    {
        Visitor::query()->delete();

        return redirect()->route('admin.visitors.index')->with('success', 'Visitor log cleared.');
    }

    /**
     * The filters from the address. Anything invalid is ignored, as on the dashboard:
     * sending the admin back with an error would loop on an address that stays invalid.
     *
     * @return array{range: int, device: string|null, country: string|null, search: string|null}
     */
    private function filters(Request $request): array
    {
        $valid = Arr::only(Validator::make($request->query(), [
            'range' => ['integer', Rule::in(self::RANGES)],
            'device' => ['string', Rule::enum(DeviceType::class)],
            'country' => ['string', 'size:2', 'alpha:ascii'],
            'search' => ['string', 'max:100'],
        ])->valid(), ['range', 'device', 'country', 'search']);

        return [
            'range' => (int) ($valid['range'] ?? self::DEFAULT_RANGE),
            'device' => $valid['device'] ?? null,
            'country' => isset($valid['country']) ? strtoupper($valid['country']) : null,
            'search' => $valid['search'] ?? null,
        ];
    }

    /**
     * @param  array{range: int, device: string|null, country: string|null, search: string|null}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function visitors(array $filters): LengthAwarePaginator
    {
        return Visitor::query()
            ->when($filters['device'], fn (Builder $query, string $device) => $query->where('device', $device))
            ->when($filters['country'], fn (Builder $query, string $country) => $query->where('country_code', $country))
            ->when($filters['search'], fn (Builder $query, string $search) => $query->search($search))
            ->latest('last_seen_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Visitor $visitor): array => $this->present($visitor));
    }

    /**
     * A visitor in the shape both pages show.
     *
     * @return array<string, mixed>
     */
    private function present(Visitor $visitor): array
    {
        return [
            'id' => $visitor->id,
            'ip' => $visitor->ip,
            'country_code' => $visitor->country_code,
            'country' => $visitor->country,
            'city' => $visitor->city,
            'isp' => $visitor->isp,
            'device' => $visitor->device->value,
            'device_label' => $visitor->device->label(),
            'os' => $visitor->os,
            'browser' => $visitor->browser,
            'source' => ReferrerSource::name($visitor->referrer),
            'last_page' => $visitor->last_page,
            'page_views' => $visitor->page_views,
            'last_seen_at' => $visitor->last_seen_at->toIso8601String(),
            'last_seen' => $visitor->last_seen_at->diffForHumans(),
            'online' => $visitor->isOnline(),
        ];
    }
}
