<?php

use App\Models\CollectionEntry;
use App\Models\Favorite;
use App\Models\PokemonCollection;
use App\Models\PokemonNote;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

test('shows core data for a pokemon id', function () {
    $this->get(route('pokedex.show', 25))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pokedex/Show')
            ->where('pokemon.id', 25)
            ->where('pokemon.slug', 'pikachu')
            ->where('pokemon.name', 'Pikachu')
            ->where('pokemon.types', ['electric'])
            ->where('pokemon.height_m', 0.4)
            ->where('pokemon.weight_kg', 6)
            ->has('pokemon.stats', 6)
            ->has('pokemon.abilities', 2)
            ->where('pokemon.genus', 'Seed Pokémon')
            ->where('pokemon.description', 'A strange seed was planted on its back.')
            ->where('pokemon.prev_id', 24)
            ->where('pokemon.next_id', 26));
});

test('the first and last pokemon have no previous or next link', function () {
    PokeApiFake::override('pokemon/1025', [...PokeApiFake::pokemonPayload(25), 'id' => 1025]);
    PokeApiFake::override('pokemon-species/1025', PokeApiFake::speciesPayload(25));

    $this->get(route('pokedex.show', 1))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.prev_id', null)->where('pokemon.next_id', 2));

    $this->get(route('pokedex.show', 1025))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.prev_id', 1024)->where('pokemon.next_id', null));
});

test('guests see no favorite, note or collections', function () {
    $this->get(route('pokedex.show', 25))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isFavorite', false)
            ->where('note', null)
            ->where('collections', []));
});

test('users see their own favorite, note and collection membership', function () {
    $user = User::factory()->create();
    Favorite::factory()->for($user)->create(['pokemon_id' => 25]);
    PokemonNote::factory()->for($user)->create(['pokemon_id' => 25, 'body' => 'Best electric mouse.']);
    $with = PokemonCollection::factory()->for($user)->create(['name' => 'Alpha']);
    $without = PokemonCollection::factory()->for($user)->create(['name' => 'Beta']);
    CollectionEntry::factory()->for($with, 'collection')->create(['pokemon_id' => 25]);
    CollectionEntry::factory()->for($without, 'collection')->create(['pokemon_id' => 4]);

    $this->actingAs($user)->get(route('pokedex.show', 25))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isFavorite', true)
            ->where('note.body', 'Best electric mouse.')
            ->has('note.updated_at')
            ->where('collections', [
                ['id' => $with->id, 'name' => 'Alpha', 'has_pokemon' => true],
                ['id' => $without->id, 'name' => 'Beta', 'has_pokemon' => false],
            ]));
});

test('does not leak another user\'s favorite, note or collections', function () {
    $other = User::factory()->create();
    Favorite::factory()->for($other)->create(['pokemon_id' => 25]);
    PokemonNote::factory()->for($other)->create(['pokemon_id' => 25]);
    PokemonCollection::factory()->for($other)->create();

    $this->actingAs(User::factory()->create())->get(route('pokedex.show', 25))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isFavorite', false)
            ->where('note', null)
            ->where('collections', []));
});

test('deferred evolution keeps every branch of a branching evolution', function () {
    $this->get(route('pokedex.show', 133))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('evolution')
            ->loadDeferredProps(fn (Assert $loaded) => $loaded
                ->where('evolution.name', 'Eevee')
                ->has('evolution.children', 3)
                ->where('evolution.children.2.name', 'Flareon')));
});

test('a single-stage pokemon has an evolution tree with no children', function () {
    $this->get(route('pokedex.show', 1))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $loaded) => $loaded
                ->where('evolution.name', 'Bulbasaur')
                ->where('evolution.children', [])));
});

test('deferred ability effects are keyed by ability name', function () {
    $this->get(route('pokedex.show', 25))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $loaded) => $loaded
                ->where('abilityEffects.static', 'Powers up moves of this ability.')
                ->has('abilityEffects.lightning-rod')));
});

test('missing english flavor text gives a null description and the page still renders', function () {
    PokeApiFake::override('pokemon-species/7', PokeApiFake::speciesPayload(7, withEnglishText: false));

    $this->get(route('pokedex.show', 7))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.description', null));
});

test('null official artwork still gives an image url', function () {
    PokeApiFake::override('pokemon/25', PokeApiFake::pokemonPayload(25, withArtwork: false));

    $this->get(route('pokedex.show', 25))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.artwork', sprintf(PokeApiFake::ARTWORK, 25)));
});

test('invalid ids and unknown names are 404', function (string $path) {
    $this->get('/pokedex/'.$path)
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('errors/Error')->where('status', 404)->where('retryable', false));
})->with(['zero' => '0', 'past the end' => '1026', 'alternate form id' => '10033', 'unknown name' => 'not-a-mon', 'missing from api' => '999']);

test('a name in any case redirects to its number', function (string $name) {
    $this->get('/pokedex/'.$name)->assertRedirect(route('pokedex.show', 25));
})->with(['pikachu', 'PIKACHU', 'Pikachu']);

test('a species whose Pokémon is a named form is reachable by the species name', function () {
    $this->get('/pokedex/giratina')->assertRedirect(route('pokedex.show', 20));

    $this->get(route('pokedex.show', 20))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pokemon.name', 'Giratina')
            ->where('pokemon.slug', 'giratina'));
});

test('a page failing to load the evolution chain does not break the rest', function () {
    PokeApiFake::override('evolution-chain/*', 500);

    $this->get(route('pokedex.show', 25))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->reload(
            // reload() instead of loadDeferredProps(): that helper asserts every deferred prop came back.
            only: ['evolution', 'abilityEffects'],
            callback: fn (Assert $reloaded) => $reloaded
                ->missing('evolution')
                ->where('abilityEffects.static', 'Powers up moves of this ability.'),
        ));
});

test('shows the friendly 503 page when core data is unavailable and uncached', function () {
    PokeApiFake::failing();

    $this->get(route('pokedex.show', 25))
        ->assertStatus(503)
        ->assertInertia(fn (Assert $page) => $page->component('errors/Error')->where('status', 503)->where('retryable', true));
});
