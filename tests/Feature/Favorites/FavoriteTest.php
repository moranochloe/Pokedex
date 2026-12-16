<?php

use App\Models\Favorite;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

test('guests are redirected to login for every favorites route', function () {
    $this->get(route('favorites.index'))->assertRedirect(route('login'));
    $this->post(route('favorites.store'), ['pokemon_id' => 25])->assertRedirect(route('login'));
    $this->delete(route('favorites.destroy', 25))->assertRedirect(route('login'));

    expect(Favorite::count())->toBe(0);
});

test('a user can favorite a pokemon and goes back where they were', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('pokedex.show', 25))
        ->post(route('favorites.store'), ['pokemon_id' => 25])
        ->assertRedirect(route('pokedex.show', 25))
        ->assertSessionHasNoErrors();

    expect($user->favorites()->pluck('pokemon_id')->all())->toBe([25]);
});

test('favoriting twice is idempotent', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('favorites.store'), ['pokemon_id' => 25])->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('favorites.store'), ['pokemon_id' => 25])->assertSessionHasNoErrors();

    expect($user->favorites()->count())->toBe(1);
});

test('pokemon_id must be an integer between 1 and 1025', function (mixed $id) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('favorites.store'), ['pokemon_id' => $id])
        ->assertSessionHasErrors('pokemon_id');

    expect(Favorite::count())->toBe(0);
})->with(['zero' => 0, 'past the end' => 1026, 'negative' => -1, 'letters' => 'abc', 'decimal' => 25.5, 'missing' => null]);

test('a user can remove a favorite', function () {
    $user = User::factory()->create();
    Favorite::factory()->for($user)->create(['pokemon_id' => 25]);

    $this->actingAs($user)->delete(route('favorites.destroy', 25))->assertRedirect();

    expect(Favorite::count())->toBe(0);
});

test('removing a favorite that no longer exists is a no-op, not an error', function () {
    $this->actingAs(User::factory()->create())
        ->delete(route('favorites.destroy', 25))
        ->assertRedirect()
        ->assertSessionHasNoErrors();
});

test('removing only affects the authenticated user\'s own row', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    Favorite::factory()->for($other)->create(['pokemon_id' => 25]);

    $this->actingAs($me)->delete(route('favorites.destroy', 25));

    expect($other->favorites()->count())->toBe(1);
});

test('removing an out of range id is a validation error', function () {
    $this->actingAs(User::factory()->create())
        ->delete(route('favorites.destroy', 5000))
        ->assertSessionHasErrors('pokemon_id');
});

test('the favorites page lists only my favorites, newest first', function () {
    $me = User::factory()->create();
    Favorite::factory()->for($me)->create(['pokemon_id' => 1, 'created_at' => now()->subDays(3)]);
    Favorite::factory()->for($me)->create(['pokemon_id' => 25, 'created_at' => now()->subDay()]);
    Favorite::factory()->for($me)->create(['pokemon_id' => 4, 'created_at' => now()->subDays(2)]);
    Favorite::factory()->create(['pokemon_id' => 7]); // someone else's

    $this->actingAs($me)->get(route('favorites.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('favorites/Index')
            ->where('pokemon.total', 3)
            ->where('pokemon.data', fn ($data) => collect($data)->pluck('id')->all() === [25, 4, 1])
            ->where('pokemon.data.0.name', 'Pikachu'));
});

test('the favorites page paginates 24 per page and clamps odd pages', function () {
    $me = User::factory()->create();
    foreach (array_slice(array_keys(PokeApiFake::roster()), 0, 30) as $i => $id) {
        Favorite::factory()->for($me)->create(['pokemon_id' => $id, 'created_at' => now()->subMinutes(100 - $i)]);
    }

    $this->actingAs($me)->get(route('favorites.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('pokemon.data', 24)
            ->where('pokemon.total', 30)
            ->where('pokemon.last_page', 2));

    $this->actingAs($me)->get(route('favorites.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('pokemon.data', 6)->where('pokemon.from', 25)->where('pokemon.to', 30));

    $this->actingAs($me)->get(route('favorites.index', ['page' => 99]))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.current_page', 2));

    $this->actingAs($me)->get(route('favorites.index', ['page' => 'abc']))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.current_page', 1));
});

test('an empty favorites page renders with no rows', function () {
    $this->actingAs(User::factory()->create())->get(route('favorites.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pokemon.data', 0)
            ->where('pokemon.total', 0)
            ->where('pokemon.from', null));
});
