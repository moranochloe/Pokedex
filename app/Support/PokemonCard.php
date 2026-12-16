<?php

namespace App\Support;

use App\Services\PokeApi\PokeApiService;

/**
 * The slim Pokémon shape sent to grid/list pages (a subset of PokeApiService::pokemon()).
 *
 * @phpstan-import-type PokemonData from PokeApiService
 *
 * @phpstan-type Card array{id: int, name: string, slug: string, artwork: string, types: list<string>}
 */
final class PokemonCard
{
    /**
     * @param  PokemonData  $pokemon
     * @return Card
     */
    public static function from(array $pokemon): array
    {
        return [
            'id' => $pokemon['id'],
            'name' => $pokemon['name'],
            'slug' => $pokemon['slug'],
            'artwork' => $pokemon['artwork'],
            'types' => $pokemon['types'],
        ];
    }

    /**
     * @param  array<int, PokemonData>  $pokemon
     * @return list<Card>
     */
    public static function many(array $pokemon): array
    {
        return array_values(array_map(self::from(...), $pokemon));
    }
}
