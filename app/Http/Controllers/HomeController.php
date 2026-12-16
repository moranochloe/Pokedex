<?php

namespace App\Http\Controllers;

use App\Exceptions\PokeApiUnavailableException;
use App\Services\PokeApi\PokeApiService;
use App\Support\PokemonCard;
use Inertia\Inertia;
use Inertia\Response;
use Random\Engine\Mt19937;
use Random\Randomizer;

class HomeController extends Controller
{
    private const FEATURED_COUNT = 6;

    /**
     * The landing page. It is decoration around the real app, so a PokéAPI outage must
     * never take it down: whatever cannot be loaded is sent as an empty list and the
     * page shows its static copy instead.
     */
    public function __invoke(PokeApiService $api): Response
    {
        return Inertia::render('Welcome', [
            'featured' => $this->attempt(fn () => PokemonCard::many($api->pokemonMany($this->featuredIds()))),
            'types' => $this->attempt(fn () => $api->types()),
        ]);
    }

    /**
     * Six distinct Pokédex numbers that stay the same all day (so the page is cacheable
     * and does not flicker between reloads) and change at midnight.
     *
     * @return list<int>
     */
    private function featuredIds(): array
    {
        $randomizer = new Randomizer(new Mt19937(crc32(now()->format('Ymd'))));
        $shuffled = $randomizer->shuffleArray(range(1, (int) config('pokedex.max_id')));

        return array_slice($shuffled, 0, self::FEATURED_COUNT);
    }

    /**
     * @template T of list<mixed>
     *
     * @param  callable(): T  $load
     * @return T|array{}
     */
    private function attempt(callable $load): array
    {
        try {
            return $load();
        } catch (PokeApiUnavailableException) {
            return [];
        }
    }
}
