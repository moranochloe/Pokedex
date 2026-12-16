<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pokedex\IndexRequest;
use App\Services\PokeApi\PokeApiService;
use App\Services\PokeApi\PokedexQuery;
use App\Support\PagedCards;
use App\Support\PokemonCard;
use Inertia\Inertia;
use Inertia\Response;

class PokedexController extends Controller
{
    public function index(IndexRequest $request, PokedexQuery $query, PokeApiService $api): Response
    {
        $result = $query->page($request->search(), $request->typeFilter(), $request->pageNumber());

        $cards = PokemonCard::many($api->pokemonMany($result['items']));

        return Inertia::render('pokedex/Index', [
            'pokemon' => PagedCards::props(
                $cards,
                $result['page'],
                $result['last_page'],
                $result['total'],
                (int) config('pokedex.per_page'),
            ),
            'filters' => ['q' => $request->search(), 'type' => $request->typeFilter()],
            'types' => $api->types(),
        ]);
    }
}
