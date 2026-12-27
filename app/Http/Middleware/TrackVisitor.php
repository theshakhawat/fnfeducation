<?php

namespace App\Http\Middleware;

use App\Models\Visitor;
use App\Support\ReferrerSource;
use App\Support\UserAgent;
use App\Support\VisitorLocator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Records pages opened on the public website for Admin → Visitors.
 */
class TrackVisitor
{
    private const COOKIE_MINUTES = 60 * 24 * 365;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Statistics must never break a page.
        try {
            if ($this->shouldRecord($request, $response)) {
                $this->rememberInCookie($request, $response, $this->record($request));
            }
        } catch (Throwable $exception) {
            Log::error('Could not record a website visit.', ['exception' => $exception]);
        }

        return $response;
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        $userAgent = trim((string) $request->userAgent());

        return config('visitors.enabled')
            && $request->isMethod('GET')
            && $response->isSuccessful()
            && $this->isPage($request, $response)
            && ! $request->prefetch()
            && ! $request->headers->has('X-Inertia-Partial-Component')
            && ! $request->is(config('visitors.ignored_paths'))
            && $userAgent !== ''
            && preg_match(config('visitors.bots'), $userAgent) === 0
            && ! $request->user()?->isAdmin();
    }

    private function isPage(Request $request, Response $response): bool
    {
        return $request->headers->has('X-Inertia')
            || str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
    }

    private function record(Request $request): Visitor
    {
        $path = $this->text($request->getPathInfo().($request->getQueryString() ? '?'.$request->getQueryString() : ''), 500);

        $visitor = DB::transaction(function () use ($request, $path): Visitor {
            $visitor = $this->returningVisitor($request);

            if ($visitor) {
                $this->updateVisitor($visitor, $request, $path);
            } else {
                $visitor = $this->createVisitor($request, $path);
            }

            $visitor->views()->create(['path' => $path, 'viewed_at' => now()]);

            return $visitor;
        });

        if ($visitor->located_at === null) {
            defer(fn () => app(VisitorLocator::class)->locate($visitor));
        }

        return $visitor;
    }

    private function returningVisitor(Request $request): ?Visitor
    {
        $key = $request->cookie(config('visitors.cookie'));

        return Str::isUuid($key) ? Visitor::firstWhere('visitor_key', $key) : null;
    }

    private function createVisitor(Request $request, string $path): Visitor
    {
        $userAgent = new UserAgent((string) $request->userAgent());

        return Visitor::create([
            'visitor_key' => (string) Str::uuid(),
            'user_id' => $request->user()?->id,
            'ip' => (string) $request->ip(),
            'device' => $userAgent->device(),
            'os' => $userAgent->os(),
            'browser' => $userAgent->browser(),
            'user_agent' => $this->text($request->userAgent(), 500),
            'referrer' => $this->externalReferrer($request),
            'landing_page' => $path,
            'last_page' => $path,
            'page_views' => 1,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);
    }

    private function updateVisitor(Visitor $visitor, Request $request, string $path): void
    {
        $ip = (string) $request->ip();

        $visitor->increment('page_views', 1, [
            'user_id' => $request->user()?->id ?? $visitor->user_id,
            'ip' => $ip,
            'last_page' => $path,
            'last_seen_at' => now(),
            ...($ip !== $visitor->ip ? ['located_at' => null] : []),
        ]);
    }

    /**
     * The page the visitor came from, unless it is on this website.
     */
    private function externalReferrer(Request $request): ?string
    {
        $referrer = $request->headers->get('referer');
        $host = ReferrerSource::host($referrer);

        return $host === null || $host === ReferrerSource::host($request->root()) ? null : $this->text($referrer, 500);
    }

    /**
     * Visitor-supplied text made safe to store: valid UTF-8, cut to the column length.
     */
    private function text(?string $value, int $length): string
    {
        return mb_substr(mb_scrub((string) $value, 'UTF-8'), 0, $length);
    }

    private function rememberInCookie(Request $request, Response $response, Visitor $visitor): void
    {
        $response->headers->setCookie(cookie(
            name: config('visitors.cookie'),
            value: $visitor->visitor_key,
            minutes: self::COOKIE_MINUTES,
            secure: (bool) (config('session.secure') ?? $request->isSecure()),
            httpOnly: true,
            sameSite: 'lax',
        ));
    }
}
