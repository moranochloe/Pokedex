<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pokedex\PokemonNoteRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PokemonNoteController extends Controller
{
    /**
     * One note per user per Pokémon: the first save creates it, later saves edit it.
     */
    public function upsert(PokemonNoteRequest $request): RedirectResponse
    {
        $body = (string) $request->validated('body');

        // createOrFirst leans on the unique index, so a double submit can't create two notes.
        $note = $request->user()->notes()->createOrFirst(['pokemon_id' => $request->pokemonId()], ['body' => $body]);

        if (! $note->wasRecentlyCreated) {
            $note->update(['body' => $body]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note saved.')]);

        return back();
    }

    public function destroy(PokemonNoteRequest $request): RedirectResponse
    {
        $request->user()->notes()->where('pokemon_id', $request->pokemonId())->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note deleted.')]);

        return back();
    }
}
