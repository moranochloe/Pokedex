<?php

namespace App\Http\Requests\Pokedex;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Save (PUT) or delete (DELETE) the user's note on `{pokemonId}`.
 */
class PokemonNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['pokemon_id' => $this->route('pokemonId')]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'pokemon_id' => ['required', 'integer', 'between:1,'.config('pokedex.max_id')],
            'body' => $this->isMethod('PUT') ? ['required', 'string', 'max:2000'] : ['nullable'],
        ];
    }

    public function pokemonId(): int
    {
        return (int) $this->validated('pokemon_id');
    }
}
