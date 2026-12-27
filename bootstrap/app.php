<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\TrackVisitor;
use App\Http\Middleware\UseCloudflareVisitorIp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only the visitor's IP is taken from proxies, never the host. Runs before TrustProxies.
        $middleware->prepend(UseCloudflareVisitorIp::class);
        $middleware->trustProxies(
            at: [...UseCloudflareVisitorIp::LOOPBACK, ...UseCloudflareVisitorIp::CLOUDFLARE],
            headers: Request::HEADER_X_FORWARDED_FOR,
        );

        // TrackVisitor wraps Inertia, so a visit Inertia answers with a page reload counts once.
        $middleware->web(append: [
            TrackVisitor::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'active' => EnsureAccountIsActive::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response) {
            if ($response->getStatusCode() === 419) {
                return back()->with('error', 'The page expired, please try again.');
            }

            return $response;
        });
    })->create();
