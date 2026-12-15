<?php

namespace App\Http\Controllers;

use Illuminate\Pagination\LengthAwarePaginator;

abstract class Controller
{
    /**
     * Turn a paginator into the small shape our React pages use.
     *
     * @template TModel
     *
     * @param  LengthAwarePaginator<int, TModel>  $paginator
     * @param  callable(TModel): array<string, mixed>  $row
     * @return array{data: list<array<string, mixed>>, total: int, current_page: int, last_page: int, prev_url: string|null, next_url: string|null}
     */
    protected function page(LengthAwarePaginator $paginator, callable $row): array
    {
        return [
            'data' => array_values(array_map($row, $paginator->items())),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'prev_url' => $paginator->previousPageUrl(),
            'next_url' => $paginator->nextPageUrl(),
        ];
    }
}
