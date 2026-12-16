<?php

namespace Database\Factories;

use App\Models\CollectionEntry;
use App\Models\PokemonCollection;
use Database\Factories\Concerns\CyclesPokemonIds;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CollectionEntry>
 */
class CollectionEntryFactory extends Factory
{
    use CyclesPokemonIds;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'collection_id' => PokemonCollection::factory(),
            'pokemon_id' => $this->nextPokemonId(),
        ];
    }
}
