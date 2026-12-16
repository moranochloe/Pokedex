<?php

namespace App\Http\Controllers;

use App\Exceptions\PokemonNotFoundException;
use App\Models\PokemonCollection;
use App\Services\PokeApi\PokeApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PokemonController extends Controller
{
    /**
     * `{pokemon}` is a dex number (1–max_id) or a name; a name redirects to its number.
     */
    public function show(Request $request, PokeApiService $api, string $pokemon): Response|RedirectResponse
    {
        if (! ctype_digit($pokemon)) {
            $slug = mb_strtolower($pokemon);

            foreach ($api->index() as $entry) {
                if ($entry['slug'] === $slug) {
                    return redirect()->route('pokedex.show', $entry['id']);
                }
            }

            throw new PokemonNotFoundException("No Pokémon named [$pokemon].");
        }

        $id = (int) $pokemon;
        $data = $api->pokemon($id); // 404s ids outside 1..max_id
        $species = $api->species($id);
        $max = (int) config('pokedex.max_id');
        $user = $request->user();

        $note = $user?->notes()->where('pokemon_id', $id)->first();

        return Inertia::render('pokedex/Show', [
            'pokemon' => [
                ...$data,
                'genus' => $species['genus'],
                'description' => $species['description'],
                'prev_id' => $id > 1 ? $id - 1 : null,
                'next_id' => $id < $max ? $id + 1 : null,
            ],
            'isFavorite' => $user?->favorites()->where('pokemon_id', $id)->exists() ?? false,
            'note' => $note === null ? null : [
                'body' => $note->body,
                'updated_at' => $note->updated_at?->toIso8601String(),
            ],
            'collections' => $user === null ? [] : $user->collections()
                ->withExists(['entries as has_pokemon' => fn ($query) => $query->where('pokemon_id', $id)])
                ->orderBy('name')
                ->get()
                ->map(fn (PokemonCollection $collection): array => [
                    'id' => $collection->id,
                    'name' => $collection->name,
                    'has_pokemon' => (bool) $collection->getAttribute('has_pokemon'),
                ])
                ->all(),
            // Secondary data loads after first paint; a failure here leaves the rest of the page intact.
            'evolution' => Inertia::defer(
                fn (): ?array => $species['evolution_chain_id'] === null
                    ? null
                    : $api->evolutionChain($species['evolution_chain_id']),
                rescue: true,
            ),
            'abilityEffects' => Inertia::defer(function () use ($api, $data): array {
                $effects = [];

                foreach ($data['abilities'] as $ability) {
                    $effects[$ability['name']] = $api->ability($ability['name'])['effect'];
                }

                return $effects;
            }, rescue: true),
        ]);
    }
}
