<?php

namespace App\Http\Requests\Pokedex;

use App\Models\PokemonCollection;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create (POST) or update (PUT) a collection. On update the owner check happens
 * before validation so a stranger gets 403, not a validation error.
 */
class CollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $collection = $this->route('collection');

        return ! $collection instanceof PokemonCollection || $this->user()->can('update', $collection);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', $this->uniqueForUser()],
            'description' => ['nullable', 'string', 'max:500'],
            // Create-and-add: lets "New collection" in the picker drop the current Pokémon straight in.
            'pokemon_id' => ['nullable', 'integer', 'between:1,'.config('pokedex.max_id')],
        ];
    }

    /**
     * Names are unique per user, ignoring case; the collection being edited is exempt.
     */
    private function uniqueForUser(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $query = $this->user()->collections()
                ->whereRaw('lower(name) = ?', [mb_strtolower((string) $value)]);

            $current = $this->route('collection');

            if ($current instanceof PokemonCollection) {
                $query->whereKeyNot($current->getKey());
            }

            if ($query->exists()) {
                $fail('You already have a collection with that name.');
            }
        };
    }
}
