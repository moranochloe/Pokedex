<?php

namespace App\Services\PokeApi;

use App\Exceptions\PokeApiUnavailableException;
use App\Exceptions\PokemonNotFoundException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The only class that talks to PokéAPI.
 *
 * Every resource is cached twice: a fresh copy (24 h) and a long-lived stale copy
 * (30 days). When the API fails we serve the stale copy and remember that we did
 * (hadStaleData()) so the UI can show a banner. With no copy at all we throw.
 *
 * A failed request also pauses PokéAPI for a while (services.pokeapi.circuit_seconds):
 * during the pause anything with a saved copy is served from it immediately, so an outage
 * costs one failed request instead of one per resource. Resources with no saved copy are
 * still requested, and any success ends the pause. A request that has a saved copy to fall
 * back on is tried once rather than retried, because waiting out three slow attempts
 * (a stalled server costs the full timeout each) to avoid using the copy is a bad trade.
 *
 * @phpstan-type PokemonData array{id: int, slug: string, name: string, artwork: string, types: list<string>, height_m: float, weight_kg: float, abilities: list<array{name: string, hidden: bool}>, stats: list<array{name: string, value: int}>}
 * @phpstan-type ChainNode array{id: int, name: string, artwork: string, children: list<array<string, mixed>>}
 */
final class PokeApiService
{
    private const ARTWORK_URL = 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/%d.png';

    /** Not real Pokémon types: `stellar` is a Terastal-only type, so no Pokémon has it. */
    private const HIDDEN_TYPES = ['unknown', 'shadow', 'stellar'];

    private const CIRCUIT_KEY = 'pokeapi:circuit';

    /**
     * Part of every saved copy's key. Raise it when the shape or meaning of what we save changes,
     * so copies saved by an older version are left behind instead of being served.
     * (v2: Pokémon are named after their species, not their default form.)
     */
    private const CACHE_VERSION = 'v2';

    private bool $stale = false;

    /** Whether this request ever saw the pause in effect, so a later success knows to end it. */
    private bool $sawPause = false;

    /**
     * Every species in dex order. The species list is used, not /pokemon: that one names the default
     * form (giratina-altered, mimikyu-disguised) and so would not match what people search for.
     *
     * @return list<array{id: int, slug: string, name: string}>
     */
    public function index(): array
    {
        $max = $this->maxId();

        return $this->remember('index', 'pokemon-species', function (array $json) use ($max) {
            $entries = [];

            foreach ($this->rows($json['results'] ?? null) as $row) {
                $id = $this->idFromUrl((string) ($row['url'] ?? ''));

                if ($id < 1 || $id > $max) {
                    continue;
                }

                $slug = (string) ($row['name'] ?? '');
                $entries[$id] = ['id' => $id, 'slug' => $slug, 'name' => Str::headline($slug)];
            }

            ksort($entries);

            return array_values($entries);
        }, ['limit' => $max]);
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return $this->remember('types', 'type', function (array $json) {
            $types = [];

            foreach ($this->rows($json['results'] ?? null) as $row) {
                $name = (string) ($row['name'] ?? '');

                if ($name !== '' && ! in_array($name, self::HIDDEN_TYPES, true)) {
                    $types[] = $name;
                }
            }

            return $types;
        }, ['limit' => 100]);
    }

    /**
     * @return list<int>
     */
    public function idsForType(string $type): array
    {
        if (! preg_match('/^[a-z][a-z-]*$/', $type)) {
            throw new PokemonNotFoundException("Unknown type [$type].");
        }

        $max = $this->maxId();

        return $this->remember("type:$type", "type/$type", function (array $json) use ($max) {
            $ids = [];

            foreach ($this->rows($json['pokemon'] ?? null) as $row) {
                $member = is_array($row['pokemon'] ?? null) ? $row['pokemon'] : [];
                $id = $this->idFromUrl((string) ($member['url'] ?? ''));

                if ($id >= 1 && $id <= $max) {
                    $ids[$id] = $id;
                }
            }

            ksort($ids);

            return array_values($ids);
        });
    }

    /**
     * @return PokemonData
     */
    public function pokemon(int $id): array
    {
        $this->assertId($id);

        return $this->remember("pokemon:$id", "pokemon/$id", fn (array $json) => $this->normalizePokemon($json));
    }

    /**
     * Fetch several Pokémon at once: cached ones are returned directly, the rest are
     * requested concurrently. An id that fails in the pool is retried on the normal
     * path (retries, then stale copy, else PokeApiUnavailableException).
     *
     * @param  list<int>  $ids
     * @return array<int, PokemonData> keyed by id, in the order requested
     */
    public function pokemonMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $found = [];
        $missing = [];

        foreach ($ids as $id) {
            $this->assertId($id);
            $fresh = Cache::get($this->freshKey("pokemon:$id"));

            if ($fresh !== null) {
                $found[$id] = $fresh;
            } else {
                $missing[] = $id;
            }
        }

        if ($missing !== []) {
            $responses = $this->paused() ? [] : Http::pool(fn (Pool $pool): array => array_map(
                fn (int $id) => $this->configure($pool->as((string) $id))->get("pokemon/$id"),
                $missing,
            ));

            // The pool already waited out the failure once (the whole timeout, if the server stalls).
            // Say so before the per-id fallbacks below, so those use their saved copies at once.
            if (array_filter($responses, $this->isOutage(...)) !== []) {
                $this->pause();
            }

            foreach ($missing as $id) {
                $response = $responses[$id] ?? null;
                $json = $response instanceof Response && $response->successful() ? $response->json() : null;

                $found[$id] = is_array($json)
                    ? $this->store("pokemon:$id", $this->normalizePokemon($json))
                    : $this->pokemon($id);
            }
        }

        $ordered = [];

        foreach ($ids as $id) {
            $ordered[$id] = $found[$id];
        }

        return $ordered;
    }

    /**
     * @return array{genus: ?string, description: ?string, evolution_chain_id: ?int}
     */
    public function species(int $id): array
    {
        $this->assertId($id);

        return $this->remember("species:$id", "pokemon-species/$id", function (array $json) {
            $description = $this->english($json['flavor_text_entries'] ?? null, 'flavor_text');
            $chain = is_array($json['evolution_chain'] ?? null) ? $json['evolution_chain'] : [];
            $chainUrl = $chain['url'] ?? null;

            return [
                'genus' => $this->english($json['genera'] ?? null, 'genus'),
                'description' => $description === null ? null : trim((string) preg_replace('/\s+/u', ' ', $description)),
                'evolution_chain_id' => is_string($chainUrl) ? $this->idFromUrl($chainUrl) : null,
            ];
        });
    }

    /**
     * @return ChainNode
     */
    public function evolutionChain(int $chainId): array
    {
        return $this->remember(
            "chain:$chainId",
            "evolution-chain/$chainId",
            fn (array $json) => $this->chainNode(is_array($json['chain'] ?? null) ? $json['chain'] : []),
        );
    }

    /**
     * @return array{name: string, effect: ?string}
     */
    public function ability(string $name): array
    {
        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            throw new PokemonNotFoundException("Unknown ability [$name].");
        }

        return $this->remember("ability:$name", "ability/$name", fn (array $json) => [
            'name' => (string) ($json['name'] ?? $name),
            'effect' => $this->english($json['effect_entries'] ?? null, 'short_effect'),
        ]);
    }

    public function artworkUrl(int $id): string
    {
        return sprintf(self::ARTWORK_URL, $id);
    }

    public function hadStaleData(): bool
    {
        return $this->stale;
    }

    public function resetStale(): void
    {
        $this->stale = false;
    }

    /**
     * End the pause after a failure, so the next call asks PokéAPI again (the banner's Retry button).
     */
    public function resume(): void
    {
        Cache::forget(self::CIRCUIT_KEY);
    }

    /**
     * Forget every cached PokéAPI response (fresh and stale).
     */
    public function flush(): void
    {
        $store = (string) config('cache.default');

        if (config("cache.stores.$store.driver") === 'database') {
            DB::connection(config("cache.stores.$store.connection"))
                ->table((string) config("cache.stores.$store.table", 'cache'))
                ->where('key', 'like', config('cache.prefix').'pokeapi:%')
                ->delete();

            return;
        }

        Cache::flush();
    }

    /**
     * @template T of array<mixed>
     *
     * @param  Closure(array<mixed>): T  $normalize
     * @param  array<string, mixed>  $query
     * @return T
     */
    private function remember(string $key, string $path, Closure $normalize, array $query = []): array
    {
        $fresh = Cache::get($this->freshKey($key));

        if ($fresh !== null) {
            return $fresh;
        }

        if ($this->paused() && Cache::has($this->staleKey($key))) {
            return $this->fallback($key, $path, 'PokéAPI failed moments ago');
        }

        // With a saved copy to fall back on, one attempt is enough; without one, keep trying.
        $attempts = Cache::has($this->staleKey($key)) ? 1 : (int) config('services.pokeapi.retries') + 1;

        try {
            $response = $this->configure(Http::retry(
                $attempts,
                (int) config('services.pokeapi.retry_sleep_ms'),
                // A 404 is a definitive answer: never retry it.
                fn (Throwable $e): bool => ! ($e instanceof RequestException && $e->response->status() === 404),
                false,
            ))->get($path, $query);
        } catch (ConnectionException|RequestException $e) {
            $this->pause();

            return $this->fallback($key, $path, $e->getMessage());
        }

        if ($response->status() === 404) {
            throw new PokemonNotFoundException("PokéAPI has no resource [$path].");
        }

        $json = $response->json();

        if (! $response->successful() || ! is_array($json)) {
            $this->pause();

            return $this->fallback($key, $path, 'HTTP '.$response->status());
        }

        return $this->store($key, $normalize($json));
    }

    /**
     * Serve the stale copy, or give up when there is none.
     */
    private function fallback(string $key, string $path, string $reason): mixed
    {
        $stale = Cache::get($this->staleKey($key));

        if ($stale === null) {
            throw new PokeApiUnavailableException("PokéAPI unavailable for [$path]: $reason");
        }

        // One log line per request is enough, however many resources fall back.
        if (! $this->stale) {
            Log::warning('PokéAPI unavailable, serving stale data.', ['path' => $path, 'reason' => $reason]);
        }

        $this->stale = true;

        return $stale;
    }

    /**
     * A pooled answer that means PokéAPI is in trouble: no connection, or an error other than 404
     * (a 404 is a definitive answer about that one id).
     */
    private function isOutage(mixed $response): bool
    {
        return $response instanceof Response
            ? ! $response->successful() && $response->status() !== 404
            : $response instanceof Throwable;
    }

    private function paused(): bool
    {
        $paused = Cache::has(self::CIRCUIT_KEY);
        $this->sawPause = $this->sawPause || $paused;

        return $paused;
    }

    private function pause(): void
    {
        Cache::put(self::CIRCUIT_KEY, true, (int) config('services.pokeapi.circuit_seconds'));
    }

    /**
     * @template T of array<mixed>
     *
     * @param  T  $data
     * @return T
     */
    private function store(string $key, array $data): array
    {
        Cache::put($this->freshKey($key), $data, (int) config('services.pokeapi.ttl'));
        Cache::put($this->staleKey($key), $data, (int) config('services.pokeapi.stale_ttl'));

        if ($this->sawPause) {
            Cache::forget(self::CIRCUIT_KEY);
            $this->sawPause = false;
        }

        return $data;
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request
            ->baseUrl((string) config('services.pokeapi.base_url'))
            ->acceptJson()
            ->withUserAgent('Pokedex-Student-Project/1.0')
            ->timeout((int) config('services.pokeapi.timeout'))
            ->connectTimeout((int) config('services.pokeapi.connect_timeout'));
    }

    /**
     * @param  array<mixed>  $json
     * @return PokemonData
     */
    private function normalizePokemon(array $json): array
    {
        $id = (int) ($json['id'] ?? 0);

        // /pokemon/{id} is the default *form* ("giratina-altered"); the species name is what the Pokédex shows.
        $species = is_array($json['species'] ?? null) ? $json['species'] : [];
        $slug = (string) (($species['name'] ?? '') !== '' ? $species['name'] : ($json['name'] ?? ''));

        $types = [];
        foreach ($this->rows($json['types'] ?? null) as $row) {
            $type = is_array($row['type'] ?? null) ? $row['type'] : [];
            $types[(int) ($row['slot'] ?? 0)] = (string) ($type['name'] ?? '');
        }
        ksort($types);

        $abilities = [];
        foreach ($this->rows($json['abilities'] ?? null) as $row) {
            $ability = is_array($row['ability'] ?? null) ? $row['ability'] : [];
            $abilities[(int) ($row['slot'] ?? 0)] = [
                'name' => (string) ($ability['name'] ?? ''),
                'hidden' => (bool) ($row['is_hidden'] ?? false),
            ];
        }
        ksort($abilities);

        $stats = [];
        foreach ($this->rows($json['stats'] ?? null) as $row) {
            $stat = is_array($row['stat'] ?? null) ? $row['stat'] : [];
            $stats[] = ['name' => (string) ($stat['name'] ?? ''), 'value' => (int) ($row['base_stat'] ?? 0)];
        }

        $sprites = is_array($json['sprites'] ?? null) ? $json['sprites'] : [];
        $other = is_array($sprites['other'] ?? null) ? $sprites['other'] : [];
        $official = is_array($other['official-artwork'] ?? null) ? $other['official-artwork'] : [];
        $artwork = $official['front_default'] ?? null;

        return [
            'id' => $id,
            'slug' => $slug,
            'name' => Str::headline($slug),
            'artwork' => is_string($artwork) && $artwork !== '' ? $artwork : $this->artworkUrl($id),
            'types' => array_values($types),
            'height_m' => round(((int) ($json['height'] ?? 0)) / 10, 1),
            'weight_kg' => round(((int) ($json['weight'] ?? 0)) / 10, 1),
            'abilities' => array_values($abilities),
            'stats' => $stats,
        ];
    }

    /**
     * @param  array<mixed>  $node
     * @return ChainNode
     */
    private function chainNode(array $node): array
    {
        $species = is_array($node['species'] ?? null) ? $node['species'] : [];
        $id = $this->idFromUrl((string) ($species['url'] ?? ''));

        $children = [];
        foreach ($this->rows($node['evolves_to'] ?? null) as $child) {
            $children[] = $this->chainNode($child);
        }

        return [
            'id' => $id,
            'name' => Str::headline((string) ($species['name'] ?? '')),
            'artwork' => $this->artworkUrl($id),
            'children' => $children,
        ];
    }

    /**
     * First English entry's value for $field, or null.
     */
    private function english(mixed $entries, string $field): ?string
    {
        foreach ($this->rows($entries) as $entry) {
            $language = is_array($entry['language'] ?? null) ? $entry['language'] : [];

            if (($language['name'] ?? null) === 'en' && isset($entry[$field])) {
                return (string) $entry[$field];
            }
        }

        return null;
    }

    /**
     * Keep only the array rows of a decoded JSON list.
     *
     * @return list<array<mixed>>
     */
    private function rows(mixed $value): array
    {
        $rows = [];

        if (is_array($value)) {
            foreach ($value as $row) {
                if (is_array($row)) {
                    $rows[] = $row;
                }
            }
        }

        return $rows;
    }

    private function idFromUrl(string $url): int
    {
        return (int) Str::afterLast(rtrim($url, '/'), '/');
    }

    private function assertId(int $id): void
    {
        if ($id < 1 || $id > $this->maxId()) {
            throw new PokemonNotFoundException("Pokémon #$id is outside the Pokédex.");
        }
    }

    private function maxId(): int
    {
        return (int) config('pokedex.max_id');
    }

    private function freshKey(string $key): string
    {
        return 'pokeapi:fresh:'.self::CACHE_VERSION.":$key";
    }

    private function staleKey(string $key): string
    {
        return 'pokeapi:stale:'.self::CACHE_VERSION.":$key";
    }
}
