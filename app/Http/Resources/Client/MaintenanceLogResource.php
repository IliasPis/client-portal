<?php

namespace App\Http\Resources\Client;

use App\Models\MaintenanceLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The client sees that maintenance took place and what was done. Who did it
 * and the internal remarks stay with the team.
 *
 * @mixin MaintenanceLog
 */
class MaintenanceLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'performed_at' => $this->performed_at->toDateString(),
            'duration_minutes' => $this->duration_minutes,
            'notes' => $this->notes_client,
            'items' => $this->items->pluck('item_key'),
        ];
    }
}
