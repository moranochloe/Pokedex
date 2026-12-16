<?php

namespace Tests\Support;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Fakes the PokéAPI endpoints used by the app with a small deterministic roster.
 *
 * Roster: 60 Pokémon (ids 1,4,5,6,7,20,25,133–136 are real names; the rest are
 * "testmon-N", type normal). Any id outside the roster answers 404.
 * Like the real API, /pokemon/{id} names the default *form* for some species
 * (id 20 is species "giratina" but the Pokémon is "giratina-altered"), while the
 * species list and the evolution chains use the plain species name.
 * The species list also holds one extra row beyond the roster (id 10033) to prove it is filtered out.
 */
final class PokeApiFake
{
    public const ARTWORK = 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/%d.png';

    private const TYPES = [
        'normal', 'fire', 'water', 'electric', 'grass', 'ice', 'fighting', 'poison', 'ground',
        'flying', 'psychic', 'bug', 'rock', 'ghost', 'dragon', 'dark', 'steel', 'fairy',
    ];

    /** Species whose /pokemon/{id} name carries a form suffix, as `giratina-altered` does on the real API. */
    private const FORM_SUFFIX = [20 => 'altered'];

    private static string $mode = 'ok';

    private static int $failStatus = 500;

    /** @var array<string, mixed> */
    private static array $overrides = [];

    public static function install(): void
    {
        self::$mode = 'ok';
        self::$failStatus = 500;
        self::$overrides = [];

        config([
            'services.pokeapi.base_url' => 'https://pokeapi.co/api/v2/',
            'services.pokeapi.retry_sleep_ms' => 0,
        ]);

        Http::fake(fn (Request $request) => self::respond($request));
    }

    public static function failing(int $status = 500): void
    {
        self::$mode = 'fail';
        self::$failStatus = $status;
    }

    public static function timingOut(): void
    {
        self::$mode = 'timeout';
    }

    public static function recover(): void
    {
        self::$mode = 'ok';
    }

    /**
     * Override one endpoint. $pattern matches the path after /api/v2/ using * wildcards
     * (e.g. "pokemon/25"). $response is an array payload, an int status code, or a Closure.
     */
    public static function override(string $pattern, mixed $response): void
    {
        self::$overrides[$pattern] = $response;
    }

    /**
     * @return array<int, array{0: string, 1: list<string>}> id => [slug, types]
     */
    public static function roster(): array
    {
        $roster = [
            1 => ['bulbasaur', ['grass', 'poison']],
            4 => ['charmander', ['fire']],
            5 => ['charmeleon', ['fire']],
            6 => ['charizard', ['fire', 'flying']],
            7 => ['squirtle', ['water']],
            20 => ['giratina', ['normal']],
            25 => ['pikachu', ['electric']],
            133 => ['eevee', ['normal']],
            134 => ['vaporeon', ['water']],
            135 => ['jolteon', ['electric']],
            136 => ['flareon', ['fire']],
        ];

        for ($id = 1; count($roster) < 60; $id++) {
            if (! isset($roster[$id])) {
                $roster[$id] = ["testmon-$id", ['normal']];
            }
        }

        ksort($roster);

        return $roster;
    }

    /**
     * @return array<string, mixed>
     */
    public static function pokemonPayload(int $id, bool $withArtwork = true): array
    {
        [$slug, $types] = self::roster()[$id];

        $stats = ['hp', 'attack', 'defense', 'special-attack', 'special-defense', 'speed'];

        return [
            'id' => $id,
            'name' => isset(self::FORM_SUFFIX[$id]) ? $slug.'-'.self::FORM_SUFFIX[$id] : $slug,
            'species' => ['name' => $slug, 'url' => "https://pokeapi.co/api/v2/pokemon-species/$id/"],
            'height' => $id === 25 ? 4 : 10,
            'weight' => $id === 25 ? 60 : 100,
            'types' => collect($types)->values()->map(fn (string $type, int $i) => [
                'slot' => $i + 1,
                'type' => ['name' => $type, 'url' => "https://pokeapi.co/api/v2/type/$type/"],
            ])->all(),
            'abilities' => [
                ['ability' => ['name' => 'static', 'url' => 'https://pokeapi.co/api/v2/ability/9/'], 'is_hidden' => false, 'slot' => 1],
                ['ability' => ['name' => 'lightning-rod', 'url' => 'https://pokeapi.co/api/v2/ability/31/'], 'is_hidden' => true, 'slot' => 3],
            ],
            'stats' => collect($stats)->map(fn (string $stat, int $i) => [
                'base_stat' => 40 + $i * 10,
                'effort' => 0,
                'stat' => ['name' => $stat, 'url' => "https://pokeapi.co/api/v2/stat/$stat/"],
            ])->all(),
            'sprites' => ['other' => ['official-artwork' => [
                'front_default' => $withArtwork ? sprintf(self::ARTWORK, $id) : null,
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function speciesPayload(int $id, bool $withEnglishText = true): array
    {
        $flavor = [['flavor_text' => 'タネポケモン', 'language' => ['name' => 'ja']]];
        if ($withEnglishText) {
            $flavor[] = ['flavor_text' => "A strange seed was\nplanted on its\fback.", 'language' => ['name' => 'en']];
        }

        return [
            'id' => $id,
            'genera' => [
                ['genus' => 'タネポケモン', 'language' => ['name' => 'ja']],
                ['genus' => 'Seed Pokémon', 'language' => ['name' => 'en']],
            ],
            'flavor_text_entries' => $flavor,
            'evolution_chain' => ['url' => 'https://pokeapi.co/api/v2/evolution-chain/'.self::chainIdFor($id).'/'],
        ];
    }

    public static function chainIdFor(int $id): int
    {
        return match (true) {
            $id === 1 => 1,
            in_array($id, [4, 5, 6], true) => 2,
            in_array($id, [133, 134, 135, 136], true) => 67,
            default => 1000 + $id,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function chainPayload(int $chainId): array
    {
        $node = fn (int $id, array $children = []) => [
            'species' => [
                'name' => self::roster()[$id][0],
                'url' => "https://pokeapi.co/api/v2/pokemon-species/$id/",
            ],
            'evolves_to' => $children,
        ];

        $chain = match (true) {
            $chainId === 1 => $node(1),
            $chainId === 2 => $node(4, [$node(5, [$node(6)])]),
            $chainId === 67 => $node(133, [$node(134), $node(135), $node(136)]),
            default => $node($chainId - 1000),
        };

        return ['id' => $chainId, 'chain' => $chain];
    }

    private static function respond(Request $request): mixed
    {
        $path = trim(Str::after(parse_url($request->url(), PHP_URL_PATH) ?: '', '/api/v2/'), '/');

        foreach (self::$overrides as $pattern => $response) {
            if (Str::is($pattern, $path)) {
                return self::build($response);
            }
        }

        if (self::$mode === 'timeout') {
            throw new ConnectionException('cURL error 28: Operation timed out');
        }

        if (self::$mode === 'fail') {
            return Http::response(['detail' => 'error'], self::$failStatus);
        }

        return self::route($path);
    }

    private static function build(mixed $response): mixed
    {
        return match (true) {
            $response instanceof Closure => $response(),
            is_int($response) => Http::response(['detail' => 'error'], $response),
            default => Http::response($response),
        };
    }

    private static function route(string $path): mixed
    {
        $roster = self::roster();

        if ($path === 'pokemon-species') {
            $results = collect($roster)->map(fn (array $row, int $id) => [
                'name' => $row[0],
                'url' => "https://pokeapi.co/api/v2/pokemon-species/$id/",
            ])->values()->all();
            $results[] = ['name' => 'venusaur-mega', 'url' => 'https://pokeapi.co/api/v2/pokemon-species/10033/'];

            return Http::response(['count' => count($results), 'results' => $results]);
        }

        if ($path === 'type') {
            $results = collect([...self::TYPES, 'unknown', 'shadow', 'stellar'])
                ->map(fn (string $name) => ['name' => $name, 'url' => "https://pokeapi.co/api/v2/type/$name/"])->all();

            return Http::response(['count' => count($results), 'results' => $results]);
        }

        if (preg_match('#^type/([a-z-]+)$#', $path, $m)) {
            $members = collect($roster)
                ->filter(fn (array $row) => in_array($m[1], $row[1], true))
                ->map(fn (array $row, int $id) => [
                    'slot' => 1,
                    'pokemon' => ['name' => $row[0], 'url' => "https://pokeapi.co/api/v2/pokemon/$id/"],
                ])->values()->all();

            return Http::response(['name' => $m[1], 'pokemon' => $members]);
        }

        if (preg_match('#^pokemon/(\d+)$#', $path, $m) && isset($roster[(int) $m[1]])) {
            return Http::response(self::pokemonPayload((int) $m[1]));
        }

        if (preg_match('#^pokemon-species/(\d+)$#', $path, $m) && isset($roster[(int) $m[1]])) {
            return Http::response(self::speciesPayload((int) $m[1]));
        }

        if (preg_match('#^evolution-chain/(\d+)$#', $path, $m)) {
            $chainId = (int) $m[1];
            if (in_array($chainId, [1, 2, 67], true) || isset($roster[$chainId - 1000])) {
                return Http::response(self::chainPayload($chainId));
            }
        }

        if (preg_match('#^ability/([a-z-]+)$#', $path, $m)) {
            return Http::response([
                'name' => $m[1],
                'effect_entries' => [
                    ['short_effect' => 'Kurzer Effekt.', 'language' => ['name' => 'de']],
                    ['short_effect' => 'Powers up moves of this ability.', 'language' => ['name' => 'en']],
                ],
            ]);
        }

        return Http::response(['detail' => 'Not found.'], 404);
    }
}
