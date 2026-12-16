<?php

use App\Models\CollectionEntry;
use App\Models\PokemonCollection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

test('guests are redirected from every collections route', function () {
    $collection = PokemonCollection::factory()->create();

    $this->get(route('collections.index'))->assertRedirect(route('login'));
    $this->post(route('collections.store'), ['name' => 'X'])->assertRedirect(route('login'));
    $this->get(route('collections.show', $collection))->assertRedirect(route('login'));
    $this->put(route('collections.update', $collection), ['name' => 'X'])->assertRedirect(route('login'));
    $this->delete(route('collections.destroy', $collection))->assertRedirect(route('login'));
    $this->post(route('collections.pokemon.store', $collection), ['pokemon_id' => 25])->assertRedirect(route('login'));
    $this->delete(route('collections.pokemon.destroy', [$collection, 25]))->assertRedirect(route('login'));

    expect(PokemonCollection::count())->toBe(1)->and(CollectionEntry::count())->toBe(0);
});

test('the owner can create, list, show, rename and delete a collection', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('collections.store'), ['name' => '  Starters  ', 'description' => 'Gen 1 favourites'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $collection = $user->collections()->firstOrFail();
    expect($collection->name)->toBe('Starters')->and($collection->description)->toBe('Gen 1 favourites');

    $this->actingAs($user)->get(route('collections.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('collections/Index')
            ->has('collections', 1)
            ->where('collections.0.id', $collection->id)
            ->where('collections.0.name', 'Starters')
            ->where('collections.0.description', 'Gen 1 favourites')
            ->where('collections.0.pokemon_count', 0)
            ->where('collections.0.preview', []));

    $this->actingAs($user)->get(route('collections.show', $collection))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('collections/Show')
            ->where('collection', ['id' => $collection->id, 'name' => 'Starters', 'description' => 'Gen 1 favourites'])
            ->where('pokemon', []));

    $this->actingAs($user)
        ->put(route('collections.update', $collection), ['name' => 'Kanto starters', 'description' => null])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
    expect($collection->refresh()->name)->toBe('Kanto starters')->and($collection->description)->toBeNull();

    $this->actingAs($user)->delete(route('collections.destroy', $collection))
        ->assertRedirect(route('collections.index'));
    expect(PokemonCollection::count())->toBe(0);
});

test('creating a collection can add the first pokemon in the same request', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('collections.store'), ['name' => 'Mice', 'pokemon_id' => 25])
        ->assertSessionHasNoErrors();

    expect($user->collections()->firstOrFail()->entries()->pluck('pokemon_id')->all())->toBe([25]);
});

test('name is required, trimmed and at most 60 characters', function (mixed $name, bool $valid) {
    $response = $this->actingAs(User::factory()->create())->post(route('collections.store'), ['name' => $name]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('name');
    expect(PokemonCollection::count())->toBe($valid ? 1 : 0);
})->with([
    'missing' => [null, false],
    'blank' => ['   ', false],
    '61 characters' => [str_repeat('a', 61), false],
    '60 characters' => [str_repeat('a', 60), true],
]);

test('description is at most 500 characters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('collections.store'), ['name' => 'A', 'description' => str_repeat('d', 501)])
        ->assertSessionHasErrors('description');
    $this->actingAs($user)->post(route('collections.store'), ['name' => 'A', 'description' => str_repeat('d', 500)])
        ->assertSessionHasNoErrors();
});

test('names are unique per user ignoring case, but another user may reuse one', function () {
    $user = User::factory()->create();
    PokemonCollection::factory()->for($user)->create(['name' => 'Favs']);
    $other = PokemonCollection::factory()->for($user)->create(['name' => 'Rares']);

    $this->actingAs($user)->post(route('collections.store'), ['name' => 'favs'])->assertSessionHasErrors('name');
    $this->actingAs($user)->put(route('collections.update', $other), ['name' => 'FAVS'])->assertSessionHasErrors('name');

    // renaming to its own current name (or only changing case) is fine
    $this->actingAs($user)->put(route('collections.update', $other), ['name' => 'Rares'])->assertSessionHasNoErrors();
    $this->actingAs($user)->put(route('collections.update', $other), ['name' => 'RARES'])->assertSessionHasNoErrors();

    $this->actingAs(User::factory()->create())->post(route('collections.store'), ['name' => 'Favs'])
        ->assertSessionHasNoErrors();
});

test('another user cannot view, update, delete, add to or remove from my collection', function () {
    $owner = User::factory()->create();
    $collection = PokemonCollection::factory()->for($owner)->create(['name' => 'Mine']);
    CollectionEntry::factory()->for($collection, 'collection')->create(['pokemon_id' => 25]);
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->get(route('collections.show', $collection))->assertForbidden();
    $this->actingAs($intruder)->put(route('collections.update', $collection), ['name' => 'Hacked'])->assertForbidden();
    $this->actingAs($intruder)->delete(route('collections.destroy', $collection))->assertForbidden();
    $this->actingAs($intruder)->post(route('collections.pokemon.store', $collection), ['pokemon_id' => 4])->assertForbidden();
    $this->actingAs($intruder)->delete(route('collections.pokemon.destroy', [$collection, 25]))->assertForbidden();

    expect($collection->refresh()->name)->toBe('Mine')
        ->and($collection->entries()->pluck('pokemon_id')->all())->toBe([25]);
});

test('forbidden and missing collections render the friendly error page', function () {
    $collection = PokemonCollection::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('collections.show', $collection))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('errors/Error')->where('status', 403)->where('retryable', false));

    $this->actingAs(User::factory()->create())->get('/collections/999999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('errors/Error')->where('status', 404));
});

test('adding a pokemon shows it on the collection page, preview and count', function () {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();

    foreach ([25, 4, 7, 1, 133] as $id) {
        $this->actingAs($user)->post(route('collections.pokemon.store', $collection), ['pokemon_id' => $id])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($user)->get(route('collections.show', $collection))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pokemon', fn ($cards) => collect($cards)->pluck('id')->all() === [25, 4, 7, 1, 133])
            ->where('pokemon.0.name', 'Pikachu'));

    $this->actingAs($user)->get(route('collections.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('collections.0.pokemon_count', 5)
            ->where('collections.0.preview', array_map(fn ($id) => sprintf(PokeApiFake::ARTWORK, $id), [25, 4, 7, 1])));
});

test('adding the same pokemon twice is idempotent', function () {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();

    $this->actingAs($user)->post(route('collections.pokemon.store', $collection), ['pokemon_id' => 25])->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('collections.pokemon.store', $collection), ['pokemon_id' => 25])->assertSessionHasNoErrors();

    expect($collection->entries()->count())->toBe(1);
});

test('adding a pokemon id outside 1..1025 fails validation', function (mixed $id) {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();

    $this->actingAs($user)->post(route('collections.pokemon.store', $collection), ['pokemon_id' => $id])
        ->assertSessionHasErrors('pokemon_id');

    expect($collection->entries()->count())->toBe(0);
})->with(['zero' => 0, 'past the end' => 1026, 'letters' => 'abc', 'missing' => null]);

test('removing a pokemon works, and removing one that is not there is a no-op', function () {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();
    CollectionEntry::factory()->for($collection, 'collection')->create(['pokemon_id' => 25]);

    $this->actingAs($user)->delete(route('collections.pokemon.destroy', [$collection, 25]))->assertRedirect();
    expect($collection->entries()->count())->toBe(0);

    $this->actingAs($user)->delete(route('collections.pokemon.destroy', [$collection, 25]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();
});

test('deleting a collection removes its entries but not other collections\' data', function () {
    $user = User::factory()->create();
    $doomed = PokemonCollection::factory()->for($user)->create();
    $kept = PokemonCollection::factory()->for($user)->create();
    CollectionEntry::factory()->for($doomed, 'collection')->create(['pokemon_id' => 25]);
    CollectionEntry::factory()->for($kept, 'collection')->create(['pokemon_id' => 25]);

    $this->actingAs($user)->delete(route('collections.destroy', $doomed));

    expect(CollectionEntry::count())->toBe(1)->and($kept->entries()->count())->toBe(1);
});

test('the index only shows my collections and uses a constant number of queries', function () {
    $queriesFor = function (int $collections): int {
        $user = User::factory()->create();
        PokemonCollection::factory()->for($user)->count($collections)->create()
            ->each(fn ($c) => CollectionEntry::factory()->for($c, 'collection')->count(2)->create());
        PokemonCollection::factory()->create(); // someone else's

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($user)->get(route('collections.index'))
            ->assertInertia(fn (Assert $page) => $page->has('collections', $collections));

        return count(DB::getQueryLog());
    };

    expect($queriesFor(6))->toBe($queriesFor(1));
});

test('an empty collection page renders', function () {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();

    $this->actingAs($user)->get(route('collections.show', $collection))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('pokemon', []));
});

// SQLite quietly answers "no such row" for `id = 'abc'`; PostgreSQL raises a type error and the page
// becomes a 500. Only digits that fit a bigint may reach the query, so everything else is a plain 404.
test('collection routes only match ids that fit a bigint', function () {
    $routes = ['collections.show', 'collections.update', 'collections.destroy', 'collections.pokemon.store', 'collections.pokemon.destroy'];

    foreach ($routes as $name) {
        $pattern = Route::getRoutes()->getByName($name)->wheres['collection'] ?? null;

        expect($pattern)->not->toBeNull("$name has no constraint on {collection}")
            ->and(preg_match("#^{$pattern}$#", '42'))->toBe(1)
            ->and(preg_match("#^{$pattern}$#", str_repeat('9', 18)))->toBe(1)
            ->and(preg_match("#^{$pattern}$#", str_repeat('9', 19)))->toBe(0)
            ->and(preg_match("#^{$pattern}$#", 'abc'))->toBe(0)
            ->and(preg_match("#^{$pattern}$#", '1; DROP'))->toBe(0)
            ->and(preg_match("#^{$pattern}$#", '99999999999999999999'))->toBe(0)
            ->and(preg_match("#^{$pattern}$#", '-1'))->toBe(0);
    }
});

test('a malformed collection id is the friendly 404 page', function () {
    $this->actingAs(User::factory()->create());

    foreach (['/collections/abc', '/collections/99999999999999999999', '/collections/1.5'] as $url) {
        $this->get($url)->assertNotFound()->assertInertia(fn (Assert $page) => $page->component('errors/Error')->where('status', 404));
    }

    // Not a 500, whichever way the unmatched URL is answered (a non-GET request gets Laravel's usual 405).
    expect($this->delete('/collections/abc/pokemon/25')->getStatusCode())->toBeBetween(400, 499);
});
