<?php

namespace Database\Factories\Concerns;

/**
 * Hands out distinct, valid Pokémon ids (1–1025) so factories never collide
 * on the (owner, pokemon_id) unique indexes.
 */
trait CyclesPokemonIds
{
    private static int $pokemonIdCursor = 0;

    protected function nextPokemonId(): int
    {
        self::$pokemonIdCursor = (self::$pokemonIdCursor % (int) config('pokedex.max_id', 1025)) + 1;

        return self::$pokemonIdCursor;
    }
}
