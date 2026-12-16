<?php

namespace Database\Factories;

use App\Models\PokemonNote;
use App\Models\User;
use Database\Factories\Concerns\CyclesPokemonIds;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PokemonNote>
 */
class PokemonNoteFactory extends Factory
{
    use CyclesPokemonIds;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'pokemon_id' => $this->nextPokemonId(),
            'body' => fake()->paragraph(),
        ];
    }
}
