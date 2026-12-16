/**
 * Shapes sent by the Pokédex controllers. Keep these in step with
 * App\Support\PokemonCard, PokeApiService (PokemonData, ChainNode) and the
 * Collection/Notes controllers.
 */

/** The slim Pokémon sent to every grid (Pokédex, Favorites, Collections, Home). */
export type PokemonCard = {
    id: number;
    name: string;
    slug: string;
    artwork: string;
    types: string[];
};

export type PokemonStat = {
    name: string;
    value: number;
};

export type PokemonAbility = {
    name: string;
    hidden: boolean;
};

export type PokemonDetail = PokemonCard & {
    height_m: number;
    weight_kg: number;
    abilities: PokemonAbility[];
    stats: PokemonStat[];
    genus: string | null;
    description: string | null;
    prev_id: number | null;
    next_id: number | null;
};

export type EvolutionNode = {
    id: number;
    name: string;
    artwork: string;
    children: EvolutionNode[];
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    from: number | null;
    to: number | null;
};

export type PokedexFilters = {
    q: string;
    type: string | null;
};

export type CollectionSummary = {
    id: number;
    name: string;
    description: string | null;
    pokemon_count: number;
    /** Up to four official-artwork URLs for the 2×2 preview. */
    preview: string[];
};

/** A collection as listed in the "add to collection" picker on the detail page. */
export type CollectionMembership = {
    id: number;
    name: string;
    has_pokemon: boolean;
};

export type PokemonNote = {
    body: string;
    updated_at: string | null;
};

/** The collection header on its own page; also what the edit dialog needs. */
export type CollectionDetail = Pick<
    CollectionSummary,
    'id' | 'name' | 'description'
>;
