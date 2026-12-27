<?php

namespace App\Support;

use App\Enums\DeviceType;
use App\Models\PageView;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Website visitor numbers. Days and months follow the office timezone; the
 * database stores UTC. "Unique visitors" are the different visitors who
 * opened at least one page in the period.
 */
class VisitorStatistics
{
    private CarbonImmutable $now;

    public function __construct()
    {
        $this->now = CarbonImmutable::now(config('site.consultation.timezone'));
    }

    /**
     * Start of a period of whole days that ends today.
     */
    public function startOfRange(int $days): CarbonImmutable
    {
        return $this->now->startOfDay()->subDays($days - 1);
    }

    /**
     * @return array{online: int, today: int, month: int, last_month: int, month_change: int|null, month_page_views: int, total: int}
     */
    public function summary(): array
    {
        $month = $this->uniqueVisitors($this->now->startOfMonth());
        $sameTimeLastMonth = $this->now->subMonthNoOverflow();
        $lastMonth = $this->uniqueVisitors($sameTimeLastMonth->startOfMonth(), $sameTimeLastMonth);

        return [
            'online' => Visitor::query()->online()->count(),
            'today' => $this->uniqueVisitors($this->now->startOfDay()),
            'month' => $month,
            'last_month' => $lastMonth,
            'month_change' => self::percentChange($month, $lastMonth),
            'month_page_views' => $this->viewsBetween($this->now->startOfMonth())->count(),
            'total' => Visitor::count(),
        ];
    }

    public function uniqueVisitors(CarbonInterface $from, ?CarbonInterface $until = null): int
    {
        return $this->viewsBetween($from, $until)->distinct()->count('visitor_id');
    }

    /**
     * Null when there is nothing to compare with.
     */
    public static function percentChange(int $current, int $previous): ?int
    {
        return $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;
    }

    /**
     * Unique visitors and page views for each day, with zeros for empty days, and for the
     * whole period (someone who came on three days is one visitor in the total).
     *
     * @return array{total_visitors: int, total_page_views: int, days: list<array{key: string, label: string, tooltip: string, visitors: int, page_views: int}>}
     */
    public function daily(int $days): array
    {
        $start = $this->startOfRange($days);
        $day = $this->localDate('viewed_at');
        $rows = $this->viewsBetween($start)
            ->selectRaw("{$day} as bucket, count(distinct visitor_id) as visitors, count(*) as total")
            ->groupBy('bucket')
            ->toBase()
            ->get()
            ->keyBy('bucket');

        $dates = array_map(function (int $offset) use ($start, $rows): array {
            $date = $start->addDays($offset);
            $row = $rows->get($date->toDateString());

            return [
                'key' => $date->toDateString(),
                'label' => $date->format('j M'),
                'tooltip' => $date->format('l, j M Y'),
                'visitors' => (int) ($row->visitors ?? 0),
                'page_views' => (int) ($row->total ?? 0),
            ];
        }, range(0, $days - 1));

        return [
            'total_visitors' => $this->uniqueVisitors($start),
            'total_page_views' => array_sum(array_column($dates, 'page_views')),
            'days' => $dates,
        ];
    }

    /**
     * Unique visitors in each of the last 12 months, with zeros for empty months.
     *
     * @return list<array{key: string, label: string, tooltip: string, visitors: int}>
     */
    public function monthly(): array
    {
        $start = $this->now->startOfMonth()->subMonths(11);
        $month = "substr({$this->localDate('viewed_at')}, 1, 7)";
        $visitors = $this->viewsBetween($start)
            ->selectRaw("{$month} as bucket, count(distinct visitor_id) as visitors")
            ->groupBy('bucket')
            ->toBase()
            ->pluck('visitors', 'bucket');

        return array_map(function (int $offset) use ($start, $visitors): array {
            $date = $start->addMonths($offset);

            return [
                'key' => $date->format('Y-m'),
                'label' => $date->format('M'),
                'tooltip' => $date->format('F Y'),
                'visitors' => (int) ($visitors[$date->format('Y-m')] ?? 0),
            ];
        }, range(0, 11));
    }

    /**
     * @return list<array{value: string, label: string, total: int}>
     */
    public function devices(int $days): array
    {
        $totals = $this->seenSince($this->startOfRange($days))
            ->selectRaw('device, count(*) as total')
            ->groupBy('device')
            ->toBase()
            ->pluck('total', 'device');

        return array_map(fn (DeviceType $device): array => [
            'value' => $device->value,
            'label' => $device->label(),
            'total' => (int) ($totals[$device->value] ?? 0),
        ], DeviceType::cases());
    }

    /**
     * Countries with the most visitors seen since the given time. Places without a
     * country code ("Unknown", "Local network") are listed by name.
     *
     * @return list<array{code: string|null, name: string, total: int}>
     */
    public function countries(CarbonInterface $since, int $limit = 8): array
    {
        return $this->seenSince($since)
            ->selectRaw('country_code, max(country) as name, count(*) as total')
            ->groupByRaw('country_code, case when country_code is null then country end')
            ->orderByDesc('total')
            ->orderBy('name')
            ->limit($limit)
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'code' => $row->country_code,
                'name' => $row->name ?? $row->country_code ?? 'Unknown',
                'total' => (int) $row->total,
            ])
            ->all();
    }

    /**
     * Where new visitors came from: the biggest sources, with the rest added up as "Other".
     *
     * @return list<array{label: string, total: int}>
     */
    public function sources(int $days, int $limit = 5): array
    {
        $totals = [];
        $referrers = Visitor::query()
            ->where('first_seen_at', '>=', $this->startOfRange($days)->utc())
            ->selectRaw('referrer, count(*) as total')
            ->groupBy('referrer')
            ->toBase()
            ->cursor();

        foreach ($referrers as $row) {
            $name = ReferrerSource::name($row->referrer);
            $totals[$name] = ($totals[$name] ?? 0) + (int) $row->total;
        }

        arsort($totals);
        $other = array_sum(array_slice($totals, $limit));
        $sources = array_slice($totals, 0, $limit) + ($other > 0 ? ['Other' => $other] : []);

        return array_map(fn (string $label, int $total): array => ['label' => $label, 'total' => $total], array_keys($sources), $sources);
    }

    /**
     * Most viewed pages, counting a page once whatever its query string.
     *
     * @return list<array{path: string, total: int}>
     */
    public function topPages(int $days, int $limit = 6): array
    {
        return $this->viewsBetween($this->startOfRange($days))
            ->selectRaw("case when instr(path, '?') > 0 then substr(path, 1, instr(path, '?') - 1) else path end as page, count(*) as total")
            ->groupBy('page')
            ->orderByDesc('total')
            ->orderBy('page')
            ->limit($limit)
            ->toBase()
            ->get()
            ->map(fn (object $row): array => ['path' => $row->page, 'total' => (int) $row->total])
            ->all();
    }

    /**
     * @return Builder<PageView>
     */
    private function viewsBetween(CarbonInterface $from, ?CarbonInterface $until = null): Builder
    {
        return PageView::query()
            ->where('viewed_at', '>=', $from->toImmutable()->utc())
            ->when($until, fn (Builder $query) => $query->where('viewed_at', '<=', $until->toImmutable()->utc()));
    }

    /**
     * @return Builder<Visitor>
     */
    private function seenSince(CarbonInterface $since): Builder
    {
        return Visitor::query()->where('last_seen_at', '>=', $since->toImmutable()->utc());
    }

    /**
     * SQL for the office date of a UTC column. Uses today's UTC offset, which is exact
     * for timezones without daylight saving time such as Asia/Dhaka.
     */
    private function localDate(string $column): string
    {
        $minutes = intdiv($this->now->getOffset(), 60);

        return DB::connection()->getDriverName() === 'sqlite'
            ? "date({$column}, '{$minutes} minutes')"
            : "date(date_add({$column}, interval {$minutes} minute))";
    }
}
