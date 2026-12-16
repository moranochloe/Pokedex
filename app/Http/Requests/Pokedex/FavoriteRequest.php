<?php

namespace App\Http\Requests\Pokedex;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a Pokémon id, taken from the body (`pokemon_id`) or the `{pokemonId}` route segment.
 */
class FavoriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
