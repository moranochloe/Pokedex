<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\PokemonCollection;
use App\Models\User;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PokeApiFake;

beforeEach(fn () => PokeApiFake::install());

// The layout reads auth.user and apiStatus.stale from the shared props on every page, error pages
// included. A missing record is thrown while the route binds, so the shared props must already be set.
test('a missing collection still carries the shared props the layout reads', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/collections/999999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/Error')
            ->where('status', 404)
            ->where('auth.user.id', $user->id)
            ->where('apiStatus.stale', false)
            ->has('favoriteIds')
            ->has('errors'));
});

test('removing a Pokémon from a collection that was deleted in another tab gets a normal 404 page', function () {
    $user = User::factory()->create();
    $collection = PokemonCollection::factory()->for($user)->create();
    $gone = $collection->id;
    $collection->delete();

    $this->actingAs($user)->delete(route('collections.pokemon.destroy', [$gone, 25]))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/Error')
            ->where('auth.user.id', $user->id));
});

test('other error pages carry the shared props too', function () {
    $user = User::factory()->create();
    $someoneElses = PokemonCollection::factory()->create();

    $this->actingAs($user)->get(route('collections.show', $someoneElses))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.id', $user->id)->has('apiStatus'));

    $this->actingAs($user)->get('/not/a/page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.id', $user->id)->has('apiStatus'));

    $this->actingAs($user)->get('/pokedex/0')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.id', $user->id)->has('apiStatus'));
});

// The shared props read the signed-in user, so Inertia has to run after the session starts, and before
// route binding so that a missing record still has them. (A feature test cannot see this through a login:
// the test app keeps the guard's user between requests, so the order is checked directly.)
test('Inertia runs after the session starts and before route binding', function () {
    $this->get('/up'); // the kernel registers the `web` group on the router when it handles a request

    $router = app('router');
    $route = $router->getRoutes()->getByName('collections.show');

    $order = array_values($router->gatherRouteMiddleware($route));
    $at = fn (string $class): int => (int) array_search($class, $order, true);

    expect($order)->toContain(HandleInertiaRequests::class, StartSession::class, SubstituteBindings::class)
        ->and($at(StartSession::class))->toBeLessThan($at(HandleInertiaRequests::class))
        ->and($at(HandleInertiaRequests::class))->toBeLessThan($at(SubstituteBindings::class));
});
