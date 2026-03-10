<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as BaseCollection;

/**
 * @template TKey of array-key
 * @template TValue
 * @extends BaseCollection<TKey, TValue>
 */
class Collection extends BaseCollection
{
    /**
     * @param  int  $perPage
     * @param  int|null  $total
     * @param  int|null  $page
     * @return LengthAwarePaginator<int, TValue>
     */
    public function paginate(int $perPage, ?int $total = null, ?int $page = null, string $pageName = 'page'): LengthAwarePaginator
    {
        $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);

        return new LengthAwarePaginator(
            $this->forPage($page, $perPage)->values(),
            $total ?: $this->count(),
            $perPage,
            $page,
            [
                'path'     => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        );
    }
}
