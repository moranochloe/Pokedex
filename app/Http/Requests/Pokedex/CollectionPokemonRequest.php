<?php

namespace App\Http\Requests\Pokedex;

use App\Models\PokemonCollection;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add or remove one Pokémon on a collection the user owns.
 */
class CollectionPokemonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $collection = $this->route('collection');

        return $collection instanceof PokemonCollection && $this->user()->can('update', $collection);
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('pokemonId') !== null) {
            $this->merge(['pokemon_id' => $this->route('pokemonId')]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'pokemon_id' => ['required', 'integer', 'between:1,'.config('pokedex.max_id')],
        ];
    }

    public function pokemonId(): int
    {
        return (int) $this->validated('pokemon_id');
    }
}
