<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

test('lists 24 per page with totals and card data', function () {
    $this->get(route('pokedex.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pokedex/Index')
            ->has('pokemon.data', 24)
            ->where('pokemon.total', 60)
            ->where('pokemon.per_page', 24)
            ->where('pokemon.current_page', 1)
            ->where('pokemon.last_page', 3)
            ->where('pokemon.from', 1)
            ->where('pokemon.to', 24)
            ->where('pokemon.data.0.id', 1)
            ->where('pokemon.data.0.name', 'Bulbasaur')
            ->where('pokemon.data.0.slug', 'bulbasaur')
            ->where('pokemon.data.0.types', ['grass', 'poison'])
            ->where('pokemon.data.0.artwork', sprintf(PokeApiFake::ARTWORK, 1))
            ->where('filters', ['q' => '', 'type' => null])
            ->has('types', 18));
});

test('later pages continue the list and the last page is short', function () {
    $this->get(route('pokedex.index', ['page' => 3]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('pokemon.data', 12)
            ->where('pokemon.current_page', 3)
            ->where('pokemon.from', 49)
            ->where('pokemon.to', 60));
});

test('guests and logged in users can both browse', function () {
    $this->get(route('pokedex.index'))->assertOk();

    $this->actingAs(User::factory()->create())->get(route('pokedex.index'))->assertOk();
});

test('searches by name substring, case-insensitive', function () {
    $this->get(route('pokedex.index', ['q' => 'CHAR']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pokemon.total', 3)
            ->where('pokemon.data.0.name', 'Charmander')
            ->where('pokemon.data.1.name', 'Charmeleon')
            ->where('pokemon.data.2.name', 'Charizard')
            ->where('filters.q', 'CHAR'));
});

test('searching a species name finds it, shown without its form suffix', function () {
    $this->get(route('pokedex.index', ['q' => 'giratina']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pokemon.total', 1)
            ->where('pokemon.data.0.id', 20)
            ->where('pokemon.data.0.name', 'Giratina'));
});

test('searches by number, with or without a hash', function (string $q) {
    $this->get(route('pokedex.index', ['q' => $q]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pokemon.total', 1)
            ->where('pokemon.data.0.slug', 'pikachu'));
})->with(['25', '#25', '0025']);

test('filters by type', function () {
    $this->get(route('pokedex.index', ['type' => 'fire']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pokemon.total', 4)
            ->where('filters.type', 'fire')
            ->where('pokemon.data', fn ($data) => collect($data)->pluck('id')->all() === [4, 5, 6, 136]));
});

test('combines search and type filter', function () {
    $this->get(route('pokedex.index', ['q' => 'char', 'type' => 'fire']))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.total', 3));

    $this->get(route('pokedex.index', ['q' => 'pika', 'type' => 'fire']))
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.total', 0));
});

test('rejects an unknown type without asking the api about it', function () {
    $this->get(route('pokedex.index', ['type' => 'banana']))
        ->assertSessionHasErrors('type');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'type/banana'));
});

test('a search with no matches is an empty page, not an error', function () {
    $this->get(route('pokedex.index', ['q' => 'zzz']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pokemon.data', 0)
            ->where('pokemon.total', 0)
            ->where('pokemon.current_page', 1)
            ->where('pokemon.last_page', 1)
            ->where('pokemon.from', null)
            ->where('pokemon.to', null));
});

test('odd search input is trimmed and treated literally', function (string $q, int $total) {
    $this->get(route('pokedex.index', ['q' => $q]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('pokemon.total', $total));
})->with([
    'empty' => ['', 60],
    'padded' => ['   pikachu  ', 1],
    'mixed case' => ['PiKaChU', 1],
    'percent is literal' => ['%', 0],
    'underscore is literal' => ['_', 0],
    'hash alone' => ['#', 0],
]);

test('a search longer than 50 characters is a validation error', function () {
    $this->get(route('pokedex.index', ['q' => str_repeat('a', 80)]))
        ->assertSessionHasErrors('q');
});

test('out of range or junk page numbers are clamped', function (mixed $page, int $expectedPage, int $rows) {
    $this->get(route('pokedex.index', ['page' => $page]))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('pokemon.current_page', $expectedPage)
            ->has('pokemon.data', $rows));
})->with([
    'zero' => [0, 1, 24],
    'negative' => [-5, 1, 24],
    'letters' => ['abc', 1, 24],
    'far past the end' => [999, 3, 12],
]);

test('keeps serving the list from the stale copy when the api goes down', function () {
    $this->get(route('pokedex.index'))->assertOk();
    $this->travel(25)->hours();
    PokeApiFake::timingOut();

    $this->get(route('pokedex.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('pokemon.data', 24));
});

test('shows a friendly 503 error page when the api is down and nothing is cached', function () {
    PokeApiFake::failing();

    $this->get(route('pokedex.index'))
        ->assertStatus(503)
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/Error')
            ->where('status', 503)
            ->where('retryable', true)
            ->has('title')
            ->has('message'));
});
