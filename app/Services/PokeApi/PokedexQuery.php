<?php

namespace App\Services\PokeApi;

/**
 * Search, type filter and pagination over the cached Pokédex index.
 * Only ids come out of here; the controller hydrates the page it needs.
 */
final class PokedexQuery
{
    public function __construct(private readonly PokeApiService $api) {}

    /**
     * @return array{items: list<int>, total: int, page: int, last_page: int} `page` is the clamped page actually returned
     */
    public function page(string $q, ?string $type, int $page): array
    {
        $entries = $this->api->index();

        if ($type !== null && $type !== '') {
            $allowed = array_flip($this->api->idsForType($type));
            $entries = array_filter($entries, fn (array $entry): bool => isset($allowed[$entry['id']]));
        }

        $q = trim($q);

        if ($q !== '') {
            $number = ltrim($q, '#');

            if ($number !== '' && ctype_digit($number)) {
                $id = (int) $number;
                $entries = array_filter($entries, fn (array $entry): bool => $entry['id'] === $id);
            } else {
                $needle = mb_strtolower($q);
                $entries = array_filter($entries, fn (array $entry): bool => str_contains($entry['slug'], $needle)
                    || str_contains(mb_strtolower($entry['name']), $needle));
            }
        }

        $ids = array_column(array_values($entries), 'id');
        $perPage = (int) config('pokedex.per_page');
        $total = count($ids);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);

        return [
            'items' => array_slice($ids, ($page - 1) * $perPage, $perPage),
            'total' => $total,
            'page' => $page,
            'last_page' => $lastPage,
        ];
    }
}
