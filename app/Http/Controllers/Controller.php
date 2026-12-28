<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * A query parameter that must be one of the given values. The first one
     * is the default, also for a value nobody offered.
     *
     * @param  non-empty-list<string>  $allowed
     */
    protected function choice(Request $request, string $key, array $allowed): string
    {
        $value = $request->query($key);

        return in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    /**
     * Column and direction of a sortable table. The first column is the
     * default.
     *
     * @param  non-empty-list<string>  $columns
     * @return array{0: string, 1: string}
     */
    protected function sorting(Request $request, array $columns): array
    {
        return [$this->choice($request, 'sort', $columns), $this->choice($request, 'direction', ['asc', 'desc'])];
    }
}
