<?php

namespace App\Policies;

use App\Models\PokemonCollection;
use App\Models\User;

/**
 * A collection belongs to exactly one user, who alone may see or change it.
 */
class PokemonCollectionPolicy
{
    public function view(User $user, PokemonCollection $collection): bool
    {
        return $collection->user_id === $user->id;
    }

    public function update(User $user, PokemonCollection $collection): bool
    {
        return $collection->user_id === $user->id;
    }

    public function delete(User $user, PokemonCollection $collection): bool
    {
        return $collection->user_id === $user->id;
    }
}
