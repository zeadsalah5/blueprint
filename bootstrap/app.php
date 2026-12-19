<?php

use Finishing\Seo\Actions\ResolveNotFound;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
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
