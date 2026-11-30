<?php

namespace App\Http\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

trait PaginatesListings
{
    /** @var list<int> */
    private const PER_PAGE_OPTIONS = [5, 10, 25, 50];

    /**
     * Devuelve los elementos de la página actual y la metadata que necesita
     * el componente de paginación de Inertia.
     *
     * @param  Builder|HasMany<object>  $query
     * @return array{items: array<int, mixed>, pagination: array<string, int|null>, perPage: int}
     */
    private function paginateListing(Builder|HasMany $query, Request $request): array
    {
        $perPage = $request->integer('per_page');
        $perPage = in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : 10;

        $paginator = $query->paginate($perPage)->withQueryString();

        return [
            'items' => $paginator->items(),
            'pagination' => $this->paginationMeta($paginator),
            'perPage' => $perPage,
        ];
    }

    /**
     * @return array{currentPage: int, lastPage: int, perPage: int, total: int, from: int|null, to: int|null}
     */
    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'currentPage' => $paginator->currentPage(),
            'lastPage' => $paginator->lastPage(),
            'perPage' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }
}
