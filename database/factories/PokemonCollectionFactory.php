<?php

namespace Database\Factories;

use App\Models\PokemonCollection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PokemonCollection>
 */
class PokemonCollectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => Str::limit(fake()->unique()->company(), 60, ''),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
