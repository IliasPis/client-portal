<?php

namespace App\Models\Concerns;

use App\Enums\Priority;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

trait SortsByPriority
{
    /** @param  Builder<static>  $query */
    #[Scope]
    protected function mostUrgentFirst(Builder $query): void
    {
        $query->orderByRaw(
            'case priority when ? then 0 when ? then 1 when ? then 2 else 3 end',
            [Priority::Urgent->value, Priority::High->value, Priority::Normal->value],
        );
    }
}
