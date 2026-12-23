<?php

namespace App\Providers;

use App\Models\Setting;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * HTTP errors shown with the website's own error page.
     *
     * @var list<int>
     */
    private const ERROR_PAGE_STATUSES = [403, 404, 419, 429, 500, 503];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()
            : Password::min(8));

        $this->renderErrorPagesWithInertia();
        $this->useMailSettingsFromAdmin();
        $this->limitPublicForms();
    }

    /**
     * Spam protection for the public booking and contact forms: from one IP
     * address, at most one submission a minute and five a day, per form. Only
     * submissions that were saved count, so fixing a typo is never blocked.
     * Over the limit, the visitor stays on the form and sees how long to wait.
     */
    private function limitPublicForms(): void
    {
        foreach (['consultation' => 'booking', 'contact' => 'message'] as $form => $noun) {
            RateLimiter::for($form, function (Request $request) use ($form, $noun): array {
                $tooMany = function (Request $request, array $headers) use ($noun): Response {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);
                    $wait = $seconds < 120 ? "{$seconds} seconds" : CarbonInterval::seconds($seconds)->cascade()->forHumans(['parts' => 2]);

                    return back()->withInput()->withErrors([
                        'rate_limit' => "You have sent too many {$noun}s. Please try again in {$wait}.",
                    ]);
                };
                // A failed submission (e.g. a validation error) carries its exception on the response.
                $saved = fn (Response $response): bool => $response->isRedirect() && ($response->exception ?? null) === null;

                return [
                    Limit::perMinute(1)->by("{$form}:minute:{$request->ip()}")->after($saved)->response($tooMany),
                    Limit::perDay(5)->by("{$form}:day:{$request->ip()}")->after($saved)->response($tooMany),
                ];
            });
        }
    }

    /**
     * Use the mail server saved in Admin → Mail Settings instead of .env. Runs when
     * mail is first used, before any mailer is created.
     */
    private function useMailSettingsFromAdmin(): void
    {
        $this->callAfterResolving('mail.manager', function (): void {
            try {
                // Emails show the website name from General Settings in their header and footer.
                config(['app.name' => Setting::general()['site_name']]);

                if (Setting::hasMailSettings()) {
                    config(Setting::mailConfig());
                }
            } catch (QueryException) {
                // The settings table does not exist yet (fresh install): keep the .env values.
            }
        });
    }

    /**
     * Show the branded error page for common HTTP errors. Server errors still
     * show Laravel's debug page while APP_DEBUG is on.
     */
    private function renderErrorPagesWithInertia(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $status = $response->statusCode();
            $request = $response->request;

            $showsDebugPage = $status >= 500 && config('app.debug');
            $wantsJson = $request->expectsJson() && ! $request->header('X-Inertia');

            if (! in_array($status, self::ERROR_PAGE_STATUSES, true) || $showsDebugPage || $wantsJson) {
                return null;
            }

            return $response->render('Error', [
                'status' => $status,
                'inAdmin' => $request->is('admin', 'admin/*') && $request->user() !== null,
            ])->withSharedData();
        });
    }
}
