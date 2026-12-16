<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pokedex\FavoriteRequest;
use App\Services\PokeApi\PokeApiService;
use App\Support\PagedCards;
use App\Support\PokemonCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends Controller
{
    public function index(Request $request, PokeApiService $api): Response
    {
        $favorites = $request->user()->favorites();
        $perPage = (int) config('pokedex.per_page');

        $total = $favorites->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(PagedCards::requestedPage($request), $lastPage);

        $ids = array_values($favorites
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->pluck('pokemon_id')
            ->map(fn ($id): int => (int) $id)
            ->all());

        return Inertia::render('favorites/Index', [
            'pokemon' => PagedCards::props(
                PokemonCard::many($api->pokemonMany($ids)),
                $page,
                $lastPage,
                $total,
                $perPage,
            ),
        ]);
    }

    public function store(FavoriteRequest $request): RedirectResponse
    {
        // createOrFirst leans on the unique index, so a double-click race is still one row.
        $request->user()->favorites()->createOrFirst(['pokemon_id' => $request->pokemonId()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added to your favorites.')]);

        return back();
    }

    public function destroy(FavoriteRequest $request): RedirectResponse
    {
        $request->user()->favorites()->where('pokemon_id', $request->pokemonId())->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Removed from your favorites.')]);

        return back();
    }
}
