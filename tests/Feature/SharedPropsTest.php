<?php

use App\Models\Favorite;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

test('guests get an empty favoriteIds list', function () {
    $this->get(route('pokedex.index'))
        ->assertInertia(fn (Assert $page) => $page->where('favoriteIds', []));
});

test('users get only their own favorite ids, sorted', function () {
    $user = User::factory()->create();
    Favorite::factory()->for($user)->create(['pokemon_id' => 25]);
    Favorite::factory()->for($user)->create(['pokemon_id' => 4]);
    Favorite::factory()->create(['pokemon_id' => 7]); // someone else's

    $this->actingAs($user)->get(route('pokedex.index'))
        ->assertInertia(fn (Assert $page) => $page->where('favoriteIds', [4, 25]));
});

test('apiStatus is not stale on a normal request', function () {
    $this->get(route('pokedex.index'))
        ->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', false));
});

test('apiStatus is stale when the page was served from the stale copy', function () {
    $this->get(route('pokedex.index'))->assertOk();
    $this->travel(25)->hours();
    PokeApiFake::timingOut();

    $this->get(route('pokedex.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', true));
});

test('the stale flag does not leak into the next request', function () {
    $this->get(route('pokedex.index'))->assertOk();
    $this->travel(25)->hours();
    PokeApiFake::timingOut();
    $this->get(route('pokedex.index'))->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', true));

    PokeApiFake::recover();
    $this->travel((int) config('services.pokeapi.circuit_seconds') + 1)->seconds();

    $this->get(route('pokedex.index'))
        ->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', false));
});

test('right after a failure a plain reload still shows saved data, so an outage stays fast', function () {
    $this->get(route('pokedex.index'))->assertOk();
    $this->travel(25)->hours();
    PokeApiFake::timingOut();
    $this->get(route('pokedex.index'))->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', true));

    PokeApiFake::recover();

    $this->get(route('pokedex.index'))
        ->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', true));
});

test('the banner\'s Retry header skips the pause and asks PokéAPI again', function () {
    $this->get(route('pokedex.index'))->assertOk();
    $this->travel(25)->hours();
    PokeApiFake::timingOut();
    $this->get(route('pokedex.index'))->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', true));

    PokeApiFake::recover();

    $this->get(route('pokedex.index'), ['X-Pokedex-Retry' => '1'])
        ->assertInertia(fn (Assert $page) => $page->where('apiStatus.stale', false));
});

test('the starter dashboard page is gone', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertNotFound();
});

test('fortify sends users to the pokedex after login', function () {
    expect(config('fortify.home'))->toBe('/pokedex');
});
