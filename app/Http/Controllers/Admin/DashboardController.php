<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConsultationStatus;
use App\Enums\CourseLevel;
use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\Course;
use App\Models\SuccessStory;
use App\Models\University;
use App\Support\VisitorStatistics;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Periods the dashboard can show: label, length and how the chart groups bookings.
     *
     * @var array<string, array{label: string, days?: int, months?: int, bucket: 'day'|'week'|'month'}>
     */
    public const RANGES = [
        '7d' => ['label' => '7 days', 'days' => 7, 'bucket' => 'day'],
        '30d' => ['label' => '30 days', 'days' => 30, 'bucket' => 'day'],
        '90d' => ['label' => '90 days', 'days' => 90, 'bucket' => 'week'],
        '12m' => ['label' => '12 months', 'months' => 12, 'bucket' => 'month'],
    ];

    public function __invoke(Request $request, VisitorStatistics $visitorStatistics): Response
    {
        $range = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : '30d';
        $timezone = config('site.consultation.timezone');
        $now = CarbonImmutable::now($timezone);
        $today = $now->toDateString();

        $config = self::RANGES[$range];
        $start = isset($config['months'])
            ? $now->startOfMonth()->subMonths($config['months'] - 1)
            : $now->startOfDay()->subDays($config['days'] - 1);
        $previousStart = isset($config['months']) ? $start->subMonths($config['months']) : $start->subDays($config['days']);

        // Bookings received in the period (created_at is stored in UTC).
        $inPeriod = fn (): Builder => Consultation::query()->where('created_at', '>=', $start->utc());
        $activeStatuses = [ConsultationStatus::Pending, ConsultationStatus::Confirmed];

        $bookings = $inPeriod()->count();
        $previousBookings = Consultation::query()->where('created_at', '>=', $previousStart->utc())->where('created_at', '<', $start->utc())->count();
        $completed = $inPeriod()->where('status', ConsultationStatus::Completed)->count();
        $cancelled = $inPeriod()->where('status', ConsultationStatus::Cancelled)->count();

        $visitors = $visitorStatistics->uniqueVisitors($start);
        $previousVisitors = $visitorStatistics->uniqueVisitors($previousStart, $start->subSecond());

        return Inertia::render('Admin/Dashboard', [
            'range' => $range,
            'ranges' => collect(self::RANGES)->map(fn (array $item, string $key): array => ['value' => $key, 'label' => $item['label']])->values(),
            'period' => ['from' => $start->toDateString(), 'to' => $today],
            'kpis' => [
                'bookings' => $bookings,
                'bookings_change' => $previousBookings > 0 ? (int) round(($bookings - $previousBookings) / $previousBookings * 100) : null,
                'previous_bookings' => $previousBookings,
                'today' => Consultation::whereDate('preferred_date', $today)->whereIn('status', $activeStatuses)->count(),
                'pending' => Consultation::where('status', ConsultationStatus::Pending)->count(),
                'unread_messages' => ContactMessage::unread()->count(),
                'messages' => ContactMessage::query()->where('created_at', '>=', $start->utc())->count(),
                'completed' => $completed,
                'completion_rate' => ($bookings - $cancelled) > 0 ? (int) round($completed / ($bookings - $cancelled) * 100) : null,
                'visitors' => $visitors,
                'previous_visitors' => $previousVisitors,
                'visitors_change' => VisitorStatistics::percentChange($visitors, $previousVisitors),
            ],
            'visitorCountries' => $visitorStatistics->countries($start, 5),
            'trend' => $this->trend($inPeriod()->pluck('created_at'), $start, $now, $config['bucket']),
            'byStatus' => $this->countBy($inPeriod(), 'status', collect(ConsultationStatus::cases())->mapWithKeys(fn (ConsultationStatus $s) => [$s->value => $s->label()])),
            'byLevel' => $this->countBy($inPeriod(), 'study_level', collect(CourseLevel::cases())->mapWithKeys(fn (CourseLevel $l) => [$l->value => $l->label()])),
            'topDestinations' => $inPeriod()
                ->selectRaw('country_id, count(*) as total')
                ->whereNotNull('country_id')
                ->groupBy('country_id')
                ->orderByDesc('total')
                ->limit(5)
                ->with('country:id,name,code')
                ->get()
                ->map(fn (Consultation $row): array => ['id' => $row->country_id, 'name' => $row->country?->name ?? '—', 'code' => $row->country?->code, 'total' => (int) $row->total]),
            'todayVisits' => Consultation::query()
                ->with(['country:id,name', 'course:id,title'])
                ->whereDate('preferred_date', $today)
                ->orderBy('preferred_time')
                ->get(['id', 'full_name', 'phone', 'country_id', 'course_id', 'study_level', 'preferred_date', 'preferred_time', 'status']),
            'awaitingConfirmation' => Consultation::query()
                ->with('country:id,name')
                ->where('status', ConsultationStatus::Pending)
                ->whereDate('preferred_date', '>', $today)
                ->orderBy('preferred_date')
                ->orderBy('preferred_time')
                ->limit(5)
                ->get(['id', 'full_name', 'phone', 'country_id', 'preferred_date', 'preferred_time', 'status']),
            'missedPending' => Consultation::query()
                ->where('status', ConsultationStatus::Pending)
                ->whereDate('preferred_date', '<', $today)
                ->count(),
            'latestMessages' => ContactMessage::query()
                ->latest()
                ->limit(5)
                ->get(['id', 'name', 'phone', 'subject', 'read_at', 'created_at']),
            'content' => [
                'countries' => ['active' => Country::active()->count(), 'total' => Country::count()],
                'universities' => ['active' => University::active()->count(), 'total' => University::count()],
                'courses' => ['active' => Course::active()->count(), 'total' => Course::count()],
                'stories' => ['active' => SuccessStory::active()->count(), 'total' => SuccessStory::count()],
            ],
            'statuses' => ConsultationStatus::options(),
        ]);
    }

    /**
     * Bookings per day, week or month across the period, including empty ones.
     *
     * @param  Collection<int, Carbon>  $createdAt
     * @return list<array{key: string, label: string, tooltip: string, total: int}>
     */
    private function trend(Collection $createdAt, CarbonImmutable $start, CarbonImmutable $now, string $bucket): array
    {
        $timezone = $now->getTimezone();
        $keyFormat = ['day' => 'Y-m-d', 'week' => 'o-\\WW', 'month' => 'Y-m'][$bucket];
        $counts = $createdAt->countBy(fn ($date): string => CarbonImmutable::parse($date)->setTimezone($timezone)->format($keyFormat));

        $period = CarbonPeriod::create(
            $bucket === 'week' ? $start->startOfWeek() : $start,
            "1 {$bucket}",
            $now,
        );

        return collect($period)->map(function ($date) use ($bucket, $keyFormat, $counts, $start, $now): array {
            $date = CarbonImmutable::instance($date);
            $from = $bucket === 'week' ? $date->max($start) : $date;
            $to = $bucket === 'week' ? $date->endOfWeek()->min($now) : null;

            return [
                'key' => $date->format($keyFormat),
                'label' => match ($bucket) {
                    'day' => $date->format('j M'),
                    'week' => $from->format('j M'),
                    'month' => $date->format('M'),
                },
                'tooltip' => match ($bucket) {
                    'day' => $date->format('l, j M Y'),
                    'week' => $from->format('j M').' – '.$to->format('j M Y'),
                    'month' => $date->format('F Y'),
                },
                'total' => (int) ($counts[$date->format($keyFormat)] ?? 0),
            ];
        })->values()->all();
    }

    /**
     * Bookings in the period grouped by a column, in the given order with zeros kept.
     *
     * @param  Builder<Consultation>  $query
     * @param  Collection<string, string>  $labels
     * @return list<array{value: string, label: string, total: int}>
     */
    private function countBy(Builder $query, string $column, Collection $labels): array
    {
        $counts = $query->selectRaw("{$column} as value, count(*) as total")->groupBy($column)->toBase()->pluck('total', 'value');

        return $labels->map(fn (string $label, string $value): array => [
            'value' => $value,
            'label' => $label,
            'total' => (int) ($counts[$value] ?? 0),
        ])->values()->all();
    }
}
