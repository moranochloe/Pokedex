<?php

namespace App\Models;

use Database\Factories\PokemonCollectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A user's named group of Pokémon (table `collections`).
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EloquentCollection<int, CollectionEntry> $entries
 * @property-read int|null $entries_count
 */
#[Fillable(['user_id', 'name', 'description'])]
class PokemonCollection extends Model
{
    /** @use HasFactory<PokemonCollectionFactory> */
    use HasFactory;

    protected $table = 'collections';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CollectionEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(CollectionEntry::class, 'collection_id');
    }
}
