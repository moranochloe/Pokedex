<?php

namespace App\Models;

use Database\Factories\CollectionEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One Pokémon inside a collection (table `collection_pokemon`).
 *
 * @property int $id
 * @property int $collection_id
 * @property int $pokemon_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['collection_id', 'pokemon_id'])]
class CollectionEntry extends Model
{
    /** @use HasFactory<CollectionEntryFactory> */
    use HasFactory;

    protected $table = 'collection_pokemon';

    /**
     * @return BelongsTo<PokemonCollection, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(PokemonCollection::class, 'collection_id');
    }
}
