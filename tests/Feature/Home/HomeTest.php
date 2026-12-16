<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(function () {
    PokeApiFake::install();

    // Every id from 1 to 56 exists in the fake roster (it also has 133–136), so that is
    // the "whole Pokédex" for these tests.
    config(['pokedex.max_id' => 56]);

    Carbon::setTestNow('2026-03-10 09:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/**
 * @return list<int>
 */
function featuredIds(string $date = '2026-03-10 09:00:00'): array
{
    Carbon::setTestNow($date);

    return array_column(test()->get(route('home'))->inertiaProps('featured'), 'id');
}

test('features six distinct Pokémon with full card data', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('featured', 6)
            ->has('featured.0', fn (Assert $card) => $card
                ->has('id')
                ->has('name')
                ->has('slug')
                ->has('artwork')
                ->has('types')));

    $ids = featuredIds();

    expect($ids)->toHaveCount(6)
        ->and(array_unique($ids))->toHaveCount(6)
        ->and(min($ids))->toBeGreaterThanOrEqual(1)
        ->and(max($ids))->toBeLessThanOrEqual(56);
});

test('the featured Pokémon do not change within a day', function () {
    $morning = featuredIds('2026-03-10 00:05:00');
    $evening = featuredIds('2026-03-10 23:55:00');

    expect($evening)->toBe($morning);
});

test('the featured Pokémon change on another day', function () {
    expect(featuredIds('2026-03-11 09:00:00'))->not->toBe(featuredIds('2026-03-10 09:00:00'));
});

test('lists the Pokémon types for the type browser', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('types', 18)
            ->where('types.0', 'normal'));
});

test('still renders when PokéAPI is down and nothing is cached', function () {
    Cache::flush();
    PokeApiFake::failing();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('featured', [])
            ->where('types', []));
});

test('still renders when PokéAPI times out and nothing is cached', function () {
    Cache::flush();
    PokeApiFake::timingOut();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('featured', [])
            ->where('types', []));
});

test('guests and logged in users can both view it', function () {
    $this->get(route('home'))->assertOk();

    $this->actingAs(User::factory()->create())->get(route('home'))->assertOk();
});
