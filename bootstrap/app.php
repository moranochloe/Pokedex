<?php

use App\Exceptions\ErrorPage;
use App\Exceptions\PokeApiUnavailableException;
use App\Exceptions\PokemonNotFoundException;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Route binding runs before appended middleware, so a missing record (404) used to be
        // thrown before the shared props existed and the error page rendered without `auth`.
        // Keep Inertia after the session and auth, but ahead of binding.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: HandleInertiaRequests::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // PokéAPI down with nothing cached: a friendly, retryable page instead of a stack trace.
        $exceptions->render(fn (PokeApiUnavailableException $e, Request $request) => ErrorPage::response(
            $request,
            503,
            'The Pokédex is taking a nap',
            "We couldn't reach the Pokémon data service and don't have a saved copy yet. Please try again in a moment.",
            retryable: true,
        ));

        $exceptions->render(fn (PokemonNotFoundException $e, Request $request) => ErrorPage::response(
            $request,
            404,
            'Wild Pokémon not found',
            "That Pokémon doesn't exist in the Pokédex. Check the number or name and try again.",
        ));

        // 403 (someone else's collection) and 404 (missing record / unknown URL) get the same friendly page.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return match ($e->getStatusCode()) {
                403 => ErrorPage::response($request, 403, 'Off limits', "You don't have access to that page."),
                404 => ErrorPage::response($request, 404, 'Page not found', "We couldn't find what you were looking for."),
                default => null,
            };
        });
    })->create();
