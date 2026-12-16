<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pokedex\CollectionRequest;
use App\Models\CollectionEntry;
use App\Models\PokemonCollection;
use App\Services\PokeApi\PokeApiService;
use App\Support\PokemonCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CollectionController extends Controller
{
    public function index(Request $request, PokeApiService $api): Response
    {
        $collections = $request->user()->collections()->withCount('entries')->orderBy('name')->get();

        // One extra query for every preview thumbnail (ids only), however many collections there are.
        $entries = CollectionEntry::query()
            ->whereIn('collection_id', $collections->modelKeys())
            ->orderBy('id')
            ->get(['collection_id', 'pokemon_id'])
            ->groupBy('collection_id');

        return Inertia::render('collections/Index', [
            'collections' => $collections->map(fn (PokemonCollection $collection): array => [
                'id' => $collection->id,
                'name' => $collection->name,
                'description' => $collection->description,
                'pokemon_count' => (int) $collection->entries_count,
                'preview' => ($entries->get($collection->id) ?? collect())
                    ->take(4)
                    ->map(fn (CollectionEntry $entry): string => $api->artworkUrl($entry->pokemon_id))
                    ->values()
                    ->all(),
            ])->values()->all(),
        ]);
    }

    public function store(CollectionRequest $request): RedirectResponse
    {
        $collection = $request->user()->collections()->create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
        ]);

        if ($request->validated('pokemon_id') !== null) {
            $collection->entries()->createOrFirst(['pokemon_id' => (int) $request->validated('pokemon_id')]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Collection created.')]);

        return back();
    }

    public function show(PokemonCollection $collection, PokeApiService $api): Response
    {
        Gate::authorize('view', $collection);

        $ids = array_values($collection->entries()
            ->orderBy('id')
            ->pluck('pokemon_id')
            ->map(fn ($id): int => (int) $id)
            ->all());

        return Inertia::render('collections/Show', [
            'collection' => [
                'id' => $collection->id,
                'name' => $collection->name,
                'description' => $collection->description,
            ],
            'pokemon' => PokemonCard::many($api->pokemonMany($ids)),
        ]);
    }

    public function update(CollectionRequest $request, PokemonCollection $collection): RedirectResponse
    {
        $collection->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Collection updated.')]);

        return back();
    }

    public function destroy(PokemonCollection $collection): RedirectResponse
    {
        Gate::authorize('delete', $collection);

        $collection->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Collection deleted.')]);

        return redirect()->route('collections.index');
    }
}
