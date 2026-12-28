<?php

namespace App\Http\Resources\Client;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ticket */
class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'priority' => $this->priority,
            'url' => $this->url,
            'website' => $this->website?->domain,
            'service' => $this->whenLoaded('service', fn () => $this->service?->name),
            'category' => $this->category?->name,
            'created_at' => $this->created_at,
            // Loaded from visibleMessages, so an internal note is not even
            // read from the database for this page.
            'messages' => TicketMessageResource::collection($this->whenLoaded('visibleMessages')),
        ];
    }
}
