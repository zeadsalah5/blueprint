<?php

use App\Http\Middleware\CaptureAttribution;
use App\Http\Middleware\EndStaleCustomerSession;
use App\Http\Middleware\KeepOutOfSearch;
use App\Http\Middleware\RequireFeature;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ErrorAlert;
use Finishing\Seo\Actions\ResolveNotFound;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Each provider names its own listeners. Discovery as well ran every one twice.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Park a visitor's first touch on their first page view. Attribution
         * read off the form's own POST would carry no campaign and no landing
         * page, so somebody who arrived from an ad a week ago would be
         * recorded as having come from nowhere.
         */
        $middleware->append(SecurityHeaders::class);
        $middleware->append(KeepOutOfSearch::class);

        $middleware->web(append: [
            CaptureAttribution::class,
        ]);

        // Before sign-in, or a closed panel would still send people to a login page.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, RequireFeature::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EndStaleCustomerSession::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $error): void {
            ErrorAlert::send($error);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * A 404 is the only place the redirect table is consulted, so a page
         * that exists never pays for it. A path with a redirect leaves with a
         * 301; one without is counted, which is what turns "the site has
         * dead links" into a list somebody can work through.
         */
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return app(ResolveNotFound::class)->handle($request);
            }

            return null;
        });
    })->create();
