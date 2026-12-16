<?php

namespace App\Http\Middleware;

use App\Services\PokeApi\PokeApiService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // New request, clean slate: the "served stale data" flag is per request.
        $pokeApi = app(PokeApiService::class);
        $pokeApi->resetStale();

        // The banner's Retry button must really retry, not wait out the pause after a failure.
        if ($request->hasHeader('X-Pokedex-Retry')) {
            $pokeApi->resume();
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Heart state for every card on the page; empty for guests.
            'favoriteIds' => fn (): array => $request->user()
                ?->favorites()
                ->orderBy('pokemon_id')
                ->pluck('pokemon_id')
                ->map(fn ($id): int => (int) $id)
                ->all() ?? [],
            // Resolved after the controller ran, and kept on partial reloads (deferred sections).
            'apiStatus' => Inertia::always(fn (): array => ['stale' => $pokeApi->hadStaleData()]),
        ];
    }
}
