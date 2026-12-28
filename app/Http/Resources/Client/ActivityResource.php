<?php

namespace App\Http\Resources\Client;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ActivityLog */
class ActivityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'actor' => new PersonResource($this->whenLoaded('actor')),
            'created_at' => $this->created_at,
            'url' => match ($this->entity_type) {
                'ticket' => route('client.requests.show', $this->entity_id),
                'task' => route('client.tasks.index'),
                'note' => route('client.notes.index'),
                'reminder' => route('client.reminders.index'),
                'invoice' => route('client.invoices.index'),
                'document' => route('client.documents.index'),
                'maintenance_log' => $this->website_id ? route('client.websites.show', $this->website_id) : null,
                default => null,
            },
        ];
    }
}
