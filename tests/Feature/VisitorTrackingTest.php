<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        config(['visitors.enabled' => true]);
        Http::preventStrayRequests();
    }

    /**
     * Open a page in a normal browser from a public IP address.
     *
     * @param  array<string, string>  $headers
     */
    private function visit(string $url, array $headers = [], string $ip = '8.8.8.8'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->get($url, ['User-Agent' => self::CHROME, ...$headers]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fakeLocation(array $overrides = []): void
    {
        Http::fake(['ipwho.is/*' => Http::response([
            'success' => true,
            'country' => 'Bangladesh',
            'country_code' => 'BD',
            'region' => 'Dhaka Division',
            'city' => 'Dhaka',
            'connection' => ['isp' => 'Grameenphone', 'org' => 'GP Ltd'],
            ...$overrides,
        ])]);
    }

    public function test_a_first_visit_saves_the_visitor_page_view_cookie_and_location(): void
    {
        $this->freezeSecond();
        $this->fakeLocation();

        $response = $this->visit('/courses?level=master', ['Referer' => 'https://www.google.com/']);

        $visitor = Visitor::sole();
        $response->assertOk()->assertCookie('site_visitor', $visitor->visitor_key);
        $this->assertDatabaseHas('visitors', [
            'ip' => '8.8.8.8',
            'user_id' => null,
            'device' => 'desktop',
            'os' => 'Windows',
            'browser' => 'Chrome',
            'user_agent' => self::CHROME,
            'referrer' => 'https://www.google.com/',
            'landing_page' => '/courses?level=master',
            'last_page' => '/courses?level=master',
            'page_views' => 1,
            'country_code' => 'BD',
            'country' => 'Bangladesh',
            'region' => 'Dhaka Division',
            'city' => 'Dhaka',
            'isp' => 'Grameenphone',
            'located_at' => now(),
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);
        $this->assertDatabaseHas('page_views', ['visitor_id' => $visitor->id, 'path' => '/courses?level=master', 'viewed_at' => now()]);
        Http::assertSentCount(1);
    }

    #[TestWith(['http://localhost', false])]
    #[TestWith(['https://localhost', true])]
    public function test_the_cookie_lasts_a_year_and_is_hidden_from_scripts(string $site, bool $secure): void
    {
        $this->fakeLocation();

        $cookie = $this->visit("{$site}/")->getCookie('site_visitor', decrypt: false);

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame($secure, $cookie->isSecure());
        $this->assertEqualsWithDelta(now()->addYear()->timestamp, $cookie->getExpiresTime(), 2 * 86400);
        $this->assertFalse(Str::isUuid($cookie->getValue()), 'The cookie must be encrypted.');
    }

    public function test_a_returning_visitor_is_recognised_by_the_cookie(): void
    {
        $this->fakeLocation();
        $visitor = Visitor::factory()->create(['ip' => '8.8.8.8', 'landing_page' => '/', 'page_views' => 4, 'last_seen_at' => now()->subDay()]);

        $this->withCookie('site_visitor', $visitor->visitor_key)->visit('/about')->assertOk();

        $this->assertDatabaseCount('visitors', 1);
        $visitor->refresh();
        $this->assertSame([5, '/', '/about'], [$visitor->page_views, $visitor->landing_page, $visitor->last_page]);
        $this->assertTrue($visitor->isOnline());
        $this->assertSame(['/about'], $visitor->views()->pluck('path')->all());
        Http::assertNothingSent();
    }

    public function test_an_unknown_or_forged_cookie_starts_a_new_visitor(): void
    {
        $this->fakeLocation();

        $this->withCookie('site_visitor', 'not-a-uuid')->visit('/')->assertOk();
        $this->withCookie('site_visitor', '7d444840-9dc0-41d1-b245-5ffdce74fad2')->visit('/')->assertOk();

        $this->assertDatabaseCount('visitors', 2);
        $this->assertDatabaseMissing('visitors', ['visitor_key' => '7d444840-9dc0-41d1-b245-5ffdce74fad2']);
    }

    public function test_a_changed_ip_is_looked_up_again(): void
    {
        $this->fakeLocation(['country' => 'Singapore', 'country_code' => 'SG', 'connection' => ['isp' => '', 'org' => 'Singtel']]);
        $visitor = Visitor::factory()->create(['ip' => '8.8.8.8']);

        $this->withCookie('site_visitor', $visitor->visitor_key)->visit('/', ip: '1.1.1.1');

        $visitor->refresh();
        $this->assertSame(['1.1.1.1', 'SG', 'Singtel'], [$visitor->ip, $visitor->country_code, $visitor->isp]);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://ipwho.is/1.1.1.1');
    }

    public function test_two_visitors_with_one_ip_need_one_lookup(): void
    {
        $this->fakeLocation();

        $this->visit('/');
        $this->visit('/');

        $this->assertSame(2, Visitor::where('country_code', 'BD')->count());
        Http::assertSentCount(1);
    }

    #[TestWith(['127.0.0.1'])]
    #[TestWith(['192.168.1.20'])]
    #[TestWith(['::1'])]
    public function test_a_private_ip_is_not_looked_up(string $ip): void
    {
        Http::fake();

        $this->visit('/', ip: $ip)->assertOk();

        $visitor = Visitor::sole();
        $this->assertSame('Local network', $visitor->country);
        $this->assertNull($visitor->country_code);
        $this->assertNotNull($visitor->located_at);
        Http::assertNothingSent();
    }

    public function test_a_failed_lookup_is_logged_and_tried_again_later(): void
    {
        Log::spy();
        Http::fake(['ipwho.is/*' => Http::sequence()
            ->push(['success' => false, 'message' => 'You have hit the monthly limit'])
            ->push(['success' => true, 'country' => 'Bangladesh', 'country_code' => 'Bangla'])]);

        $this->visit('/')->assertOk();
        $visitor = Visitor::sole();
        $this->assertNull($visitor->located_at);
        Log::shouldHaveReceived('warning')->once();

        // Still within the few minutes after the failure: no second call.
        $this->withCookie('site_visitor', $visitor->visitor_key)->visit('/about')->assertOk();
        Http::assertSentCount(1);

        $this->travel(6)->minutes();
        $this->withCookie('site_visitor', $visitor->visitor_key)->visit('/about')->assertOk();
        $visitor->refresh();
        $this->assertNotNull($visitor->located_at);
        $this->assertSame('Bangladesh', $visitor->country);
        $this->assertNull($visitor->country_code, 'Only two-letter codes are accepted.');
    }

    public function test_an_unreachable_lookup_service_does_not_break_the_page(): void
    {
        Http::fake(['ipwho.is/*' => Http::failedConnection()]);

        $this->visit('/')->assertOk();

        $this->assertNull(Visitor::sole()->located_at);
    }

    public function test_the_location_lookup_can_be_switched_off(): void
    {
        config(['visitors.geo.enabled' => false]);
        Http::fake();

        $this->visit('/');

        $this->assertNull(Visitor::sole()->located_at);
        Http::assertNothingSent();
    }

    public function test_a_page_opened_inside_the_website_is_counted(): void
    {
        $this->fakeLocation();
        $version = $this->visit('/')->inertiaPage()['version'];

        $this->visit('/about', ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version])->assertOk();

        $this->assertSame(['/', '/about'], PageView::orderBy('id')->pluck('path')->all());
    }

    public function test_a_visit_that_inertia_reloads_is_not_counted_twice(): void
    {
        $this->visit('/about', ['X-Inertia' => 'true', 'X-Inertia-Version' => 'old'])->assertConflict();

        $this->assertDatabaseEmpty('page_views');
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function ignoredRequests(): array
    {
        return [
            'search engine' => ['/', ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']],
            'command line tool' => ['/', ['User-Agent' => 'curl/8.0']],
            'link preview' => ['/', ['User-Agent' => 'facebookexternalhit/1.1']],
            'no user agent' => ['/', ['User-Agent' => '']],
            'browser prefetch' => ['/', ['Sec-Purpose' => 'prefetch;prerender']],
            'Inertia prefetch' => ['/', ['Purpose' => 'prefetch']],
            'partial reload' => ['/', ['X-Inertia-Partial-Component' => 'Home']],
            'page not found' => ['/no-such-page', []],
            'admin panel' => ['/admin', []],
            'health check' => ['/up', []],
            'secret reset link' => ['/reset-password/secret-token?email=a@example.com', []],
        ];
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('ignoredRequests')]
    public function test_requests_that_are_not_page_visits_are_ignored(string $url, array $headers): void
    {
        $this->visit($url, $headers)->assertCookieMissing('site_visitor');

        $this->assertDatabaseEmpty('visitors');
    }

    public function test_form_submissions_are_not_counted(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->post('/contact', [], ['User-Agent' => self::CHROME])->assertRedirect();

        $this->assertDatabaseEmpty('visitors');
    }

    public function test_nothing_is_recorded_when_tracking_is_off(): void
    {
        config(['visitors.enabled' => false]);

        $this->visit('/')->assertOk()->assertCookieMissing('site_visitor');

        $this->assertDatabaseEmpty('visitors');
    }

    public function test_admins_are_not_counted(): void
    {
        $this->actingAs(User::factory()->create())->visit('/')->assertOk();

        $this->assertDatabaseEmpty('visitors');
    }

    public function test_a_signed_in_account_without_admin_access_is_linked_and_stays_linked(): void
    {
        $this->fakeLocation();
        $user = User::factory()->inactive()->create();
        $visitor = Visitor::factory()->create(['ip' => '8.8.8.8']);

        $this->actingAs($user)->withCookie('site_visitor', $visitor->visitor_key)->visit('/');
        $this->assertSame($user->id, $visitor->refresh()->user_id);

        auth()->logout();
        $this->withCookie('site_visitor', $visitor->visitor_key)->visit('/about');
        $this->assertSame($user->id, $visitor->refresh()->user_id);
    }

    #[TestWith(['http://localhost/courses'])]
    #[TestWith(['http://www.localhost/courses'])]
    public function test_links_inside_the_website_are_not_a_source(string $referrer): void
    {
        $this->fakeLocation();

        $this->visit('/about', ['Referer' => $referrer]);

        $this->assertNull(Visitor::sole()->referrer);
    }

    public function test_long_and_broken_text_is_made_safe_to_store(): void
    {
        $this->fakeLocation();

        $this->visit('/about?q='.str_repeat('a', 900), [
            'User-Agent' => self::CHROME." \xB1\x31".str_repeat('u', 900),
            'Referer' => 'https://example.com/'.str_repeat('r', 900),
        ])->assertOk();

        $visitor = Visitor::sole();
        foreach (['landing_page', 'last_page', 'user_agent', 'referrer'] as $column) {
            $this->assertSame(500, mb_strlen($visitor->$column), $column);
        }
        $this->assertTrue(mb_check_encoding($visitor->user_agent, 'UTF-8'));
    }

    public function test_a_recording_error_is_logged_and_the_page_still_opens(): void
    {
        Log::spy();
        Exceptions::fake();
        Schema::drop('page_views');

        $this->visit('/')->assertOk();

        Log::shouldHaveReceived('error')->once();
        Exceptions::assertNothingReported();
        $this->assertDatabaseEmpty('visitors');
    }
}
