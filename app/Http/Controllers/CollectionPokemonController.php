<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pokedex\CollectionPokemonRequest;
use App\Models\PokemonCollection;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class CollectionPokemonController extends Controller
{
    public function store(CollectionPokemonRequest $request, PokemonCollection $collection): RedirectResponse
    {
        // createOrFirst leans on the unique index: adding twice (or double-clicking) is still one row.
        $collection->entries()->createOrFirst(['pokemon_id' => $request->pokemonId()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added to :name.', ['name' => $collection->name])]);

        return back();
    }

    public function destroy(CollectionPokemonRequest $request, PokemonCollection $collection): RedirectResponse
    {
        $collection->entries()->where('pokemon_id', $request->pokemonId())->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Removed from :name.', ['name' => $collection->name])]);

        return back();
    }
}
