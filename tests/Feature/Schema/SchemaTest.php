<?php

use App\Models\CollectionEntry;
use App\Models\Favorite;
use App\Models\PokemonCollection;
use App\Models\PokemonNote;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('favorites are unique per user and pokemon', function () {
    $user = User::factory()->create();
    Favorite::factory()->for($user)->create(['pokemon_id' => 25]);

    expect(fn () => Favorite::factory()->for($user)->create(['pokemon_id' => 25]))
        ->toThrow(QueryException::class);
});

test('two users can favorite the same pokemon', function () {
    Favorite::factory()->for(User::factory())->create(['pokemon_id' => 25]);
    Favorite::factory()->for(User::factory())->create(['pokemon_id' => 25]);

    expect(Favorite::count())->toBe(2);
});

test('collection entries are unique per collection and pokemon', function () {
    $collection = PokemonCollection::factory()->create();
    CollectionEntry::factory()->for($collection, 'collection')->create(['pokemon_id' => 4]);

    expect(fn () => CollectionEntry::factory()->for($collection, 'collection')->create(['pokemon_id' => 4]))
        ->toThrow(QueryException::class);
});

test('notes are unique per user and pokemon', function () {
    $user = User::factory()->create();
    PokemonNote::factory()->for($user)->create(['pokemon_id' => 133]);

    expect(fn () => PokemonNote::factory()->for($user)->create(['pokemon_id' => 133]))
        ->toThrow(QueryException::class);
});

test('user exposes favorites, collections and notes relations', function () {
    $user = User::factory()->create();
    Favorite::factory()->for($user)->create();
    PokemonCollection::factory()->for($user)->create();
    PokemonNote::factory()->for($user)->create();

    expect($user->favorites)->toHaveCount(1)
        ->and($user->collections)->toHaveCount(1)
        ->and($user->notes)->toHaveCount(1);
});

test('deleting a user cascades favorites, collections, entries and notes', function () {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();
    CollectionEntry::factory()->for($collection, 'collection')->create();
    Favorite::factory()->for($user)->create();
    PokemonNote::factory()->for($user)->create();

    $user->delete();

    expect(Favorite::count())->toBe(0)
        ->and(PokemonCollection::count())->toBe(0)
        ->and(CollectionEntry::count())->toBe(0)
        ->and(PokemonNote::count())->toBe(0);
});

test('collections load entry counts in a single query', function () {
    $user = User::factory()->create();
    PokemonCollection::factory()->for($user)->count(3)->create()
        ->each(fn ($collection) => CollectionEntry::factory()->for($collection, 'collection')->count(2)->create());

    DB::enableQueryLog();
    $collections = $user->collections()->withCount('entries')->get();

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and($collections->pluck('entries_count')->all())->toBe([2, 2, 2]);
});
