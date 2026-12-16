<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The paginated-card payload every grid page sends (Pokédex, Favorites).
 *
 * @phpstan-import-type Card from PokemonCard
 */
final class PagedCards
{
    /**
     * `?page=` as a positive int; letters, zero and negatives fall back to 1.
     */
    public static function requestedPage(Request $request): int
    {
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT);

        return $page === false ? 1 : max(1, $page);
    }

    /**
     * @param  list<Card>  $cards
     * @return array{data: list<Card>, current_page: int, last_page: int, total: int, per_page: int, from: ?int, to: ?int}
     */
    public static function props(array $cards, int $page, int $lastPage, int $total, int $perPage): array
    {
        $from = $cards === [] ? null : ($page - 1) * $perPage + 1;

        return [
            'data' => $cards,
            'current_page' => $page,
            'last_page' => $lastPage,
            'total' => $total,
            'per_page' => $perPage,
            'from' => $from,
            'to' => $from === null ? null : $from + count($cards) - 1,
        ];
    }
}
