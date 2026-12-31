<?php

namespace App\Http\Controllers\Crm\Concerns;

use Illuminate\Http\Request;

trait HasPerPageSelector
{
    /**
     * Allowed page sizes for the "Show: 5 / 10 / 15 / 20" control shared
     * across every CRM table. Falls back to 10 for anything else (missing,
     * tampered, or an old bookmarked link from before this existed).
     */
    private const PER_PAGE_OPTIONS = [5, 10, 15, 20];

    private function perPage(Request $request): int
    {
        $value = (int) $request->get('per_page', 10);

        return in_array($value, self::PER_PAGE_OPTIONS, true) ? $value : 10;
    }

    /** One page of a list that was sorted in PHP. */
    private function pageOf(\Illuminate\Support\Collection $list, Request $request): \Illuminate\Pagination\LengthAwarePaginator
    {
        $size = $this->perPage($request);
        $page = min(max(1, (int) $request->get('page', 1)), max(1, (int) ceil($list->count() / $size)));

        return (new \Illuminate\Pagination\LengthAwarePaginator($list->forPage($page, $size)->values(), $list->count(), $size, $page, ['path' => $request->url()]))->withQueryString();
    }
}
