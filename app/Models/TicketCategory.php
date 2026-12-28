<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_type_id', 'name', 'creates_task', 'is_active', 'sort_order'])]
class TicketCategory extends Model
{
    protected function casts(): array
    {
        return [
            'creates_task' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<ServiceType, $this> */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * What a client may choose: the general categories and those of the
     * service types they actually have.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function offeredTo(Builder $query, int $clientId): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->whereNull('service_type_id')
                ->orWhereIn('service_type_id', Service::query()->select('service_type_id')->where('client_id', $clientId)));
    }
}
