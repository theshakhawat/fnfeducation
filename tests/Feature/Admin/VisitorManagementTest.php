<?php

namespace Tests\Feature\Admin;

use App\Enums\DeviceType;
use App\Models\PageView;
use App\Models\User;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VisitorManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 21 December 2026, 09:00 in Dhaka.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Dhaka'));
        $this->admin = User::factory()->create();
    }

    private function dhaka(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'Asia/Dhaka')->utc();
    }

    /**
     * A visitor who opened a page at each of these Dhaka times.
     *
     * @param  list<string>  $times
     * @param  array<string, mixed>  $attributes
     */
    private function visitorAt(array $times, array $attributes = [], string $path = '/'): Visitor
    {
        $visitor = Visitor::factory()->create([
            'first_seen_at' => $this->dhaka($times[0]),
            'last_seen_at' => $this->dhaka(end($times)),
            'page_views' => count($times),
            ...$attributes,
        ]);

        foreach ($times as $time) {
            PageView::factory()->for($visitor)->create(['path' => $path, 'viewed_at' => $this->dhaka($time)]);
        }

        return $visitor;
    }

    public function test_guests_cannot_view_or_clear_the_log(): void
    {
        $visitor = Visitor::factory()->create();

        $this->get('/admin/visitors')->assertRedirect(route('login'));
        $this->get("/admin/visitors/{$visitor->id}")->assertRedirect(route('login'));
        $this->delete('/admin/visitors')->assertRedirect(route('login'));

        $this->assertModelExists($visitor);
    }

    #[TestWith(['get', '/admin/visitors'])]
    #[TestWith(['delete', '/admin/visitors'])]
    public function test_accounts_without_admin_access_cannot_view_or_clear_the_log(string $method, string $url): void
    {
        $visitor = Visitor::factory()->create();

        $this->actingAs(User::factory()->inactive()->create())->{$method}($url)->assertRedirect(route('login'));

        $this->assertModelExists($visitor);
    }

    public function test_summary_numbers(): void
    {
        $this->visitorAt(['2026-11-10 10:00', '2026-12-21 08:57', '2026-12-21 08:58']);
        $this->visitorAt(['2026-12-21 00:30']);
        $this->visitorAt(['2026-12-20 23:30']);
        $this->visitorAt(['2026-11-21 08:59']);
        $this->visitorAt(['2026-11-21 09:01']);
        $this->visitorAt(['2026-11-30 10:00']);

        $this->actingAs($this->admin)->get('/admin/visitors')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Visitors/Index')
                ->where('summary', [
                    'online' => 1,
                    'today' => 2,
                    'month' => 3,
                    'last_month' => 2,
                    'month_change' => 50,
                    'month_page_views' => 4,
                    'total' => 6,
                ]));
    }

    public function test_last_month_is_compared_correctly_on_the_31st(): void
    {
        $this->travelTo($this->dhaka('2027-03-31 12:00'));
        $this->visitorAt(['2027-02-28 11:00']);
        $this->visitorAt(['2027-02-28 13:00']);
        $this->visitorAt(['2027-03-01 11:00']);

        $this->actingAs($this->admin)->get('/admin/visitors')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.month', 1)
                ->where('summary.last_month', 1)
                ->where('summary.month_change', 0));
    }

    public function test_daily_and_monthly_charts_include_empty_periods(): void
    {
        // 00:30 on the 20th in Dhaka is still the 19th in UTC.
        $this->visitorAt(['2026-12-20 00:30', '2026-12-20 15:00', '2026-12-21 08:00']);
        $this->visitorAt(['2026-12-20 15:00']);
        $this->visitorAt(['2026-12-15 00:00']);
        $this->visitorAt(['2026-12-14 23:59']);
        $this->visitorAt(['2026-01-01 00:00']);
        $this->visitorAt(['2025-12-31 23:59']);

        $this->actingAs($this->admin)->get('/admin/visitors?range=7')
            ->assertInertia(fn (Assert $page) => $page
                ->missing('daily')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('daily.total_visitors', 3)
                    ->where('daily.total_page_views', 5)
                    ->has('daily.days', 7)
                    ->where('daily.days.0', ['key' => '2026-12-15', 'label' => '15 Dec', 'tooltip' => 'Tuesday, 15 Dec 2026', 'visitors' => 1, 'page_views' => 1])
                    ->where('daily.days.1.visitors', 0)
                    ->where('daily.days.5.visitors', 2)
                    ->where('daily.days.5.page_views', 3)
                    ->where('daily.days.6.visitors', 1)
                    ->has('monthly', 12)
                    ->where('monthly.0', ['key' => '2026-01', 'label' => 'Jan', 'tooltip' => 'January 2026', 'visitors' => 1])
                    ->where('monthly.5.visitors', 0)
                    ->where('monthly.11.visitors', 4)));
    }

    public function test_devices_countries_sources_and_pages_in_the_range(): void
    {
        $this->visitorAt(['2026-12-20 10:00'], ['device' => DeviceType::Mobile, 'referrer' => 'https://www.google.com/'], '/courses?level=master');
        $this->visitorAt(['2026-12-20 10:00'], ['device' => DeviceType::Mobile, 'referrer' => 'https://google.com.bd/'], '/courses');
        $this->visitorAt(['2026-12-20 10:00'], ['country_code' => 'SG', 'country' => 'Singapore']);
        Visitor::factory()->notLocated()->create();
        Visitor::factory()->notLocated()->create(['country' => 'Local network']);
        $this->visitorAt(['2026-10-01 10:00'], ['device' => DeviceType::Tablet], '/old');

        $this->actingAs($this->admin)->get('/admin/visitors')
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('devices', [
                    ['value' => 'mobile', 'label' => 'Mobile', 'total' => 2],
                    ['value' => 'desktop', 'label' => 'Desktop', 'total' => 3],
                    ['value' => 'tablet', 'label' => 'Tablet', 'total' => 0],
                ])
                ->has('countries', 4)
                ->where('countries.0', ['code' => 'BD', 'name' => 'Bangladesh', 'total' => 2])
                ->where('countries', fn ($countries): bool => collect($countries)->pluck('name')->sort()->values()->all() === ['Bangladesh', 'Local network', 'Singapore', 'Unknown'])
                ->where('sources', [['label' => 'Direct', 'total' => 3], ['label' => 'Google', 'total' => 2]])
                ->where('topPages', [['path' => '/courses', 'total' => 2], ['path' => '/', 'total' => 1]])));
    }

    public function test_small_sources_are_added_up_as_other(): void
    {
        foreach (['a', 'b', 'c', 'd', 'e'] as $site) {
            Visitor::factory()->count(2)->create(['referrer' => "https://{$site}.example/"]);
        }
        Visitor::factory()->create(['referrer' => 'https://f.example/']);
        Visitor::factory()->create(['referrer' => 'https://g.example/']);

        $this->actingAs($this->admin)->get('/admin/visitors')
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('sources', 6)
                ->where('sources.5', ['label' => 'Other', 'total' => 2])));
    }

    public function test_the_list_shows_the_latest_visitors_first_in_pages_of_20(): void
    {
        Visitor::factory()->count(20)->create(['last_seen_at' => now()->subDay()]);
        $online = Visitor::factory()->notLocated()->create(['referrer' => 'https://m.facebook.com/']);

        $this->actingAs($this->admin)->get('/admin/visitors')
            ->assertInertia(fn (Assert $page) => $page
                ->has('visitors.data', 20)
                ->where('visitors.total', 21)
                ->where('visitors.data.0.id', $online->id)
                ->where('visitors.data.0.online', true)
                ->where('visitors.data.0.country', null)
                ->where('visitors.data.0.source', 'Facebook')
                ->where('visitors.data.1.online', false));
        $this->get('/admin/visitors?page=2')->assertInertia(fn (Assert $page) => $page->has('visitors.data', 1));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function matchingFilters(): array
    {
        return [
            'device' => ['device=mobile'],
            'country' => ['country=SG'],
            'country in lowercase' => ['country=sg'],
            'ip' => ['search=43.173'],
            'country name' => ['search=singap'],
            'city' => ['search=Jurong'],
            'isp' => ['search=Singtel'],
            'last page' => ['search=/contact'],
            'landing page' => ['search=/services'],
            'browser' => ['search=Safari'],
            'os' => ['search=iOS'],
            'referrer' => ['search=reddit'],
            'all together' => ['device=mobile&country=SG&search=Singtel'],
        ];
    }

    #[DataProvider('matchingFilters')]
    public function test_the_list_can_be_filtered_and_searched(string $query): void
    {
        Visitor::factory()->create(['ip' => '8.8.8.8']);
        $match = Visitor::factory()->create([
            'ip' => '43.173.180.23', 'device' => DeviceType::Mobile, 'country_code' => 'SG', 'country' => 'Singapore', 'city' => 'Jurong', 'isp' => 'Singtel',
            'last_page' => '/contact', 'landing_page' => '/services', 'browser' => 'Safari', 'os' => 'iOS', 'referrer' => 'https://reddit.com/',
        ]);

        $this->actingAs($this->admin)->get("/admin/visitors?{$query}")
            ->assertInertia(fn (Assert $page) => $page->has('visitors.data', 1)->where('visitors.data.0.id', $match->id));
    }

    public function test_search_does_not_escape_the_other_filters(): void
    {
        Visitor::factory()->create(['device' => DeviceType::Desktop, 'isp' => 'Singtel']);

        $this->actingAs($this->admin)->get('/admin/visitors?device=mobile&search=Singtel')
            ->assertInertia(fn (Assert $page) => $page->has('visitors.data', 0));
    }

    public function test_invalid_filters_are_ignored(): void
    {
        Visitor::factory()->create();

        $this->actingAs($this->admin)->get('/admin/visitors?range=365&device=fridge&country=BGD&search[]=x&page=zero')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters', ['range' => 30, 'device' => null, 'country' => null, 'search' => null])
                ->has('visitors.data', 1));
    }

    public function test_visitor_details_show_the_latest_100_pages(): void
    {
        $visitor = Visitor::factory()->create(['referrer' => 'https://www.reddit.com/r/study', 'page_views' => 101]);
        PageView::factory()->for($visitor)->create(['path' => '/first', 'viewed_at' => now()->subHour()]);
        PageView::factory()->for($visitor)->count(99)->create(['path' => '/middle', 'viewed_at' => now()->subMinutes(30)]);
        PageView::factory()->for($visitor)->create(['path' => '/latest', 'viewed_at' => now()]);
        PageView::factory()->create(['path' => '/someone-else']);

        $this->actingAs($this->admin)->get("/admin/visitors/{$visitor->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Visitors/Show')
                ->where('visitor.ip', $visitor->ip)
                ->where('visitor.region', 'Dhaka Division')
                ->where('visitor.source', 'reddit.com')
                ->where('visitor.referrer_url', 'https://www.reddit.com/r/study')
                ->where('visitor.user', null)
                ->has('pages', 100)
                ->where('pages.0.path', '/latest')
                ->where('pages.99.path', '/middle'));
    }

    public function test_details_link_the_account_but_never_an_unsafe_referrer(): void
    {
        $user = User::factory()->inactive()->create(['name' => 'Rahim']);
        $visitor = Visitor::factory()->for($user)->create(['referrer' => 'javascript://example.com/%0Aalert(1)']);

        $this->actingAs($this->admin)->get("/admin/visitors/{$visitor->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('visitor.user', ['id' => $user->id, 'name' => 'Rahim'])
                ->where('visitor.referrer_url', null));
    }

    public function test_clearing_the_log_removes_visitors_and_page_views_only(): void
    {
        $user = User::factory()->inactive()->create();
        PageView::factory()->for(Visitor::factory()->for($user))->create();
        PageView::factory()->create();

        $this->actingAs($this->admin)->delete('/admin/visitors?device=mobile')
            ->assertRedirect(route('admin.visitors.index'))
            ->assertSessionHas('success', 'Visitor log cleared.');

        $this->assertDatabaseEmpty('visitors');
        $this->assertDatabaseEmpty('page_views');
        $this->assertDatabaseCount('users', 2);
    }

    public function test_deleting_an_account_keeps_its_visitor(): void
    {
        $user = User::factory()->inactive()->create();
        $visitor = Visitor::factory()->for($user)->create();

        $user->delete();

        $this->assertNull($visitor->refresh()->user_id);
    }

    public function test_the_daily_schedule_deletes_only_old_visitors(): void
    {
        config(['visitors.keep_months' => 13]);
        $old = Visitor::factory()->create(['last_seen_at' => now()->subMonthsNoOverflow(13)->subMinute()]);
        $oldView = PageView::factory()->for($old)->create();
        $recent = Visitor::factory()->create(['first_seen_at' => now()->subYears(3), 'last_seen_at' => now()->subMonthsNoOverflow(13)->addMinute()]);

        $this->artisan('schedule:list')->expectsOutputToContain('model:prune')->assertSuccessful();
        $this->artisan('model:prune', ['--model' => [Visitor::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelMissing($oldView);
        $this->assertModelExists($recent);
    }

    public function test_the_dashboard_shows_visitors_and_their_countries(): void
    {
        $this->visitorAt(['2026-12-20 10:00']);
        $this->visitorAt(['2026-12-19 10:00', '2026-12-20 10:00'], ['country_code' => 'SG', 'country' => 'Singapore']);
        $this->visitorAt(['2026-11-21 23:59'], ['country_code' => 'FR', 'country' => 'France']);

        $this->actingAs($this->admin)->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.visitors', 2)
                ->where('kpis.previous_visitors', 1)
                ->where('kpis.visitors_change', 100)
                ->where('visitorCountries', [
                    ['code' => 'BD', 'name' => 'Bangladesh', 'total' => 1],
                    ['code' => 'SG', 'name' => 'Singapore', 'total' => 1],
                ]));
    }
}
