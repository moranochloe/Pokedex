<?php

use App\Exceptions\PokeApiUnavailableException;
use App\Exceptions\PokemonNotFoundException;
use App\Services\PokeApi\PokeApiService;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Support\PokeApiFake;

beforeEach(function () {
    PokeApiFake::install();
    $this->api = app(PokeApiService::class);
});

test('second call is served from cache', function () {
    $first = $this->api->pokemon(25);
    $second = $this->api->pokemon(25);

    expect($second)->toBe($first)
        ->and($first['slug'])->toBe('pikachu');
    Http::assertSentCount(1);
});

test('pokemon is normalized for the app', function () {
    $pikachu = $this->api->pokemon(25);

    expect($pikachu['id'])->toBe(25)
        ->and($pikachu['name'])->toBe('Pikachu')
        ->and($pikachu['types'])->toBe(['electric'])
        ->and($pikachu['height_m'])->toBe(0.4)
        ->and($pikachu['weight_kg'])->toBe(6.0)
        ->and($pikachu['abilities'])->toBe([
            ['name' => 'static', 'hidden' => false],
            ['name' => 'lightning-rod', 'hidden' => true],
        ])
        ->and($pikachu['stats'])->toHaveCount(6)
        ->and($pikachu['stats'][0])->toBe(['name' => 'hp', 'value' => 40])
        ->and($pikachu['artwork'])->toBe(sprintf(PokeApiFake::ARTWORK, 25));
});

test('null official artwork falls back to the artwork url pattern', function () {
    PokeApiFake::override('pokemon/25', PokeApiFake::pokemonPayload(25, withArtwork: false));

    expect($this->api->pokemon(25)['artwork'])->toBe($this->api->artworkUrl(25))
        ->and($this->api->artworkUrl(25))->toBe(sprintf(PokeApiFake::ARTWORK, 25));
});

test('index lists ids 1..max_id sorted and drops alternate forms', function () {
    $index = $this->api->index();

    expect($index)->toHaveCount(60)
        ->and($index[0])->toBe(['id' => 1, 'slug' => 'bulbasaur', 'name' => 'Bulbasaur'])
        ->and(collect($index)->pluck('id')->all())->toBe(collect($index)->pluck('id')->sort()->values()->all())
        ->and(collect($index)->pluck('id'))->not->toContain(10033)
        ->and(collect($index)->firstWhere('id', 2)['name'])->toBe('Testmon 2');
});

// PokéAPI's /pokemon/{id} names the default *form* for some species (giratina-altered, deoxys-normal,
// mimikyu-disguised, maushold-family-of-four, about 35 of them). A Pokédex lists species.
test('a Pokémon is named after its species, not its default form', function () {
    $giratina = $this->api->pokemon(20);

    expect($giratina['slug'])->toBe('giratina')
        ->and($giratina['name'])->toBe('Giratina');
});

test('a payload without a species still falls back to its own name', function () {
    $payload = PokeApiFake::pokemonPayload(25);
    unset($payload['species']);
    PokeApiFake::override('pokemon/25', $payload);

    expect($this->api->pokemon(25)['name'])->toBe('Pikachu');
});

test('the index lists species names, so a species can be found by the name people know', function () {
    $entry = collect($this->api->index())->firstWhere('id', 20);

    expect($entry)->toBe(['id' => 20, 'slug' => 'giratina', 'name' => 'Giratina']);
});

test('copies saved before names were taken from the species are not served', function () {
    // What the earlier version stored: the form slug as the name, under its own cache keys.
    $old = ['id' => 20, 'slug' => 'giratina-altered', 'name' => 'Giratina Altered', 'artwork' => 'x', 'types' => [], 'height_m' => 1.0, 'weight_kg' => 1.0, 'abilities' => [], 'stats' => []];
    Cache::put('pokeapi:fresh:pokemon:20', $old, 3600);
    Cache::put('pokeapi:fresh:index', [['id' => 20, 'slug' => 'giratina-altered', 'name' => 'Giratina Altered']], 3600);

    expect($this->api->pokemon(20)['name'])->toBe('Giratina')
        ->and(collect($this->api->index())->firstWhere('id', 20)['slug'])->toBe('giratina');
});

test('types excludes unknown, shadow and stellar (not real Pokémon types)', function () {
    $types = $this->api->types();

    expect($types)->toHaveCount(18)
        ->and($types)->toContain('fire')
        ->and($types)->not->toContain('unknown')
        ->and($types)->not->toContain('shadow')
        ->and($types)->not->toContain('stellar');
});

test('idsForType returns sorted ids within range', function () {
    expect($this->api->idsForType('fire'))->toBe([4, 5, 6, 136]);
});

test('idsForType rejects malformed type names without calling the api', function () {
    expect(fn () => $this->api->idsForType('../etc'))->toThrow(PokemonNotFoundException::class);
    Http::assertNothingSent();
});

test('species text whitespace is normalized and genus is english', function () {
    $species = $this->api->species(1);

    expect($species['description'])->toBe('A strange seed was planted on its back.')
        ->and($species['genus'])->toBe('Seed Pokémon')
        ->and($species['evolution_chain_id'])->toBe(1);
});

test('species without english flavor text has null description', function () {
    PokeApiFake::override('pokemon-species/7', PokeApiFake::speciesPayload(7, withEnglishText: false));

    expect($this->api->species(7)['description'])->toBeNull();
});

test('evolution chain keeps branches', function () {
    $eevee = $this->api->evolutionChain(67);

    expect($eevee['name'])->toBe('Eevee')
        ->and($eevee['id'])->toBe(133)
        ->and($eevee['children'])->toHaveCount(3)
        ->and(collect($eevee['children'])->pluck('name')->all())->toBe(['Vaporeon', 'Jolteon', 'Flareon'])
        ->and($eevee['children'][0]['artwork'])->toBe(sprintf(PokeApiFake::ARTWORK, 134));
});

test('evolution chain supports linear lines and single stage', function () {
    $line = $this->api->evolutionChain(2);

    expect($line['children'][0]['children'][0]['name'])->toBe('Charizard')
        ->and($this->api->evolutionChain(1)['children'])->toBe([]);
});

test('ability returns the english short effect', function () {
    expect($this->api->ability('static'))->toBe(['name' => 'static', 'effect' => 'Powers up moves of this ability.']);
});

test('fresh cache hits do not flag stale data', function () {
    $this->api->pokemon(25);
    $this->api->pokemon(25);

    expect($this->api->hadStaleData())->toBeFalse();
});

test('timeout falls back to the stale copy and flags it', function () {
    $this->api->pokemon(25);
    $this->travel(25)->hours();
    PokeApiFake::timingOut();

    $fallback = $this->api->pokemon(25);

    expect($fallback['slug'])->toBe('pikachu')
        ->and($this->api->hadStaleData())->toBeTrue();

    $this->api->resetStale();
    expect($this->api->hadStaleData())->toBeFalse();
});

test('server error with a stale copy falls back to it', function () {
    $this->api->pokemon(25);
    $this->travel(25)->hours();
    PokeApiFake::failing(503);

    expect($this->api->pokemon(25)['slug'])->toBe('pikachu')
        ->and($this->api->hadStaleData())->toBeTrue();
});

test('stale copy expires after 30 days', function () {
    $this->api->pokemon(25);
    $this->travel(31)->days();
    PokeApiFake::failing();

    expect(fn () => $this->api->pokemon(25))->toThrow(PokeApiUnavailableException::class);
});

test('server error with no cache throws unavailable', function () {
    PokeApiFake::failing();

    expect(fn () => $this->api->pokemon(25))->toThrow(PokeApiUnavailableException::class);
});

test('timeout with no cache throws unavailable', function () {
    PokeApiFake::timingOut();

    expect(fn () => $this->api->index())->toThrow(PokeApiUnavailableException::class);
});

test('retries twice before giving up', function () {
    PokeApiFake::failing();

    try {
        $this->api->pokemon(25);
    } catch (PokeApiUnavailableException) {
    }

    Http::assertSentCount(3);
});

test('404 is not found, not unavailable, and is not retried', function () {
    expect(fn () => $this->api->pokemon(999))->toThrow(PokemonNotFoundException::class);
    Http::assertSentCount(1);
});

test('pokemonMany pools only uncached ids and returns them keyed by id', function () {
    $this->api->pokemon(1);

    $many = $this->api->pokemonMany([1, 4, 7]);

    expect(array_keys($many))->toBe([1, 4, 7])
        ->and($many[4]['slug'])->toBe('charmander');
    Http::assertSentCount(3); // 1 warm-up + ids 4 and 7
});

test('pokemonMany serves expired ids from the stale copy when the api is down', function () {
    $this->api->pokemonMany([1, 4]);
    $this->travel(25)->hours();
    PokeApiFake::timingOut();

    $many = $this->api->pokemonMany([1, 4]);

    expect(array_keys($many))->toBe([1, 4])
        ->and($this->api->hadStaleData())->toBeTrue();
});

test('pokemonMany throws unavailable when an id cannot be resolved anywhere', function () {
    PokeApiFake::failing();

    expect(fn () => $this->api->pokemonMany([1, 4]))->toThrow(PokeApiUnavailableException::class);
});

test('flush clears the cache so the next call hits the api again', function () {
    $this->api->pokemon(25);
    $this->api->flush();
    $this->api->pokemon(25);

    Http::assertSentCount(2);
});

// --- Outage behaviour: one failure must not make every other call pay the retry cost again ---

test('after one failed call, other expired resources are served from their saved copy without more requests', function (string $outage) {
    $attempts = 0;
    Event::listen(RequestSending::class, function () use (&$attempts) {
        $attempts++; // counts timed-out attempts too, which the HTTP fake does not record
    });

    $this->api->index();
    $this->api->types();
    $this->travel(25)->hours();
    PokeApiFake::$outage();

    $this->api->index(); // one attempt (a saved copy is in hand), then the saved copy
    $types = $this->api->types(); // saved copy straight away

    expect($types)->toContain('electric')
        ->and($this->api->hadStaleData())->toBeTrue();
    expect($attempts)->toBe(3); // 2 warm-up + 1 attempt for index; none for types
})->with(['server error' => 'failing', 'timeout' => 'timingOut']);

test('a whole page of expired pokemon costs one pool during an outage, not a retry cycle each', function () {
    $this->api->pokemonMany([1, 4, 7, 10, 25]);
    $this->travel(25)->hours();
    PokeApiFake::failing();

    $many = $this->api->pokemonMany([1, 4, 7, 10, 25]);

    expect(array_keys($many))->toBe([1, 4, 7, 10, 25])
        ->and($this->api->hadStaleData())->toBeTrue();
    Http::assertSentCount(10); // 5 warm-up + the 5 in the pool; every card then comes from its saved copy
});

// A server that accepts the connection and then stalls costs the full timeout per attempt. Once the pool
// has shown that, nothing else may wait for it again: that was 8 s for the pool plus a retry cycle per card.
test('a failed pool opens the pause, so no card is requested again', function (string $outage) {
    $attempts = 0;
    Event::listen(RequestSending::class, function () use (&$attempts) {
        $attempts++;
    });

    $this->api->pokemonMany([1, 4, 7, 10, 25]);
    $this->travel(25)->hours();
    PokeApiFake::$outage();
    $attempts = 0;

    $this->api->pokemonMany([1, 4, 7, 10, 25]);

    expect($attempts)->toBe(5) // the pool, nothing after it
        ->and(Cache::has('pokeapi:circuit'))->toBeTrue();
})->with(['server error' => 'failing', 'timeout' => 'timingOut']);

test('a request that comes back 404 in the pool does not open the pause', function () {
    $this->api->pokemonMany([1, 4]);
    $this->travel(25)->hours();
    PokeApiFake::override('pokemon/4', 404);

    expect(fn () => $this->api->pokemonMany([1, 4]))->toThrow(PokemonNotFoundException::class)
        ->and(Cache::has('pokeapi:circuit'))->toBeFalse();
});

test('with a saved copy in hand a failing request is tried once, not three times', function (string $outage) {
    $attempts = 0;
    Event::listen(RequestSending::class, function () use (&$attempts) {
        $attempts++;
    });

    $this->api->types();
    $this->travel(25)->hours();
    PokeApiFake::$outage();
    $attempts = 0;

    $types = $this->api->types();

    expect($types)->toContain('electric')
        ->and($this->api->hadStaleData())->toBeTrue()
        ->and($attempts)->toBe(1);
})->with(['server error' => 'failing', 'timeout' => 'timingOut']);

test('the pause outlasts a full retry cycle, so a hanging API is not probed again straight away', function () {
    expect((int) config('services.pokeapi.circuit_seconds'))->toBeGreaterThanOrEqual(3 * (int) config('services.pokeapi.timeout'));
});

test('pokemonMany skips the pool while PokéAPI is known to be down', function () {
    $this->api->index();
    $this->api->pokemonMany([1, 4]);
    $this->travel(25)->hours();
    PokeApiFake::failing();

    $this->api->index(); // opens the circuit: one attempt
    $many = $this->api->pokemonMany([1, 4]);

    expect(array_keys($many))->toBe([1, 4]);
    Http::assertSentCount(4); // 3 warm-up + 1 attempt; the pool is never sent
});

test('PokéAPI is tried again once the pause has passed', function () {
    $this->api->types();
    $this->travel(25)->hours();
    PokeApiFake::failing();
    $this->api->types(); // opens the circuit
    PokeApiFake::recover();

    $this->api->types(); // still inside the pause: saved copy, no request
    Http::assertSentCount(2); // 1 warm-up + 1 attempt

    $this->travel((int) config('services.pokeapi.circuit_seconds') + 1)->seconds();
    $this->api->resetStale();
    $types = $this->api->types();

    expect($types)->toContain('electric')
        ->and($this->api->hadStaleData())->toBeFalse();
    Http::assertSentCount(3);
});

test('flush also ends the pause', function () {
    $this->api->types();
    $this->travel(25)->hours();
    PokeApiFake::failing();
    $this->api->types();

    expect(Cache::has('pokeapi:circuit'))->toBeTrue();

    $this->api->flush();

    expect(Cache::has('pokeapi:circuit'))->toBeFalse();
});

test('a resource with no saved copy is still requested during the pause, and a success ends the pause', function () {
    $this->api->types();
    $this->travel(25)->hours();
    PokeApiFake::failing();
    $this->api->types(); // opens the circuit
    PokeApiFake::recover();

    $pikachu = $this->api->pokemon(25); // nothing saved for it, so it must go to the API

    expect($pikachu['slug'])->toBe('pikachu');
    Http::assertSentCount(3); // 1 warm-up + 1 attempt + pokemon/25

    $this->api->resetStale();
    $this->api->types(); // the success above ended the pause, so this one asks the API again

    expect($this->api->hadStaleData())->toBeFalse();
    Http::assertSentCount(4);
});

test('a 404 is an answer, not an outage: it does not pause PokéAPI', function () {
    $this->api->types();
    $this->travel(25)->hours();

    expect(fn () => $this->api->pokemon(999))->toThrow(PokemonNotFoundException::class);

    $this->api->types();

    expect($this->api->hadStaleData())->toBeFalse();
    Http::assertSentCount(3); // warm-up + the 404 + types again
});
