<?php

namespace App\Http\Resources\Client;

use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a client may know about their own website. The server, its address,
 * the database, the versions and the internal notes are missing on purpose.
 *
 * @mixin Website
 */
class WebsiteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'domain' => $this->domain,
            'production_url' => $this->production_url,
            'status' => $this->status,
            'cms' => $this->cms,
            'hosting_provider' => $this->hosting_provider,
            'ssl_provider' => $this->ssl_provider,
            'ssl_expires_at' => $this->ssl_expires_at?->toDateString(),
            'notes' => $this->client_visible_notes,
            'services_count' => $this->whenCounted('services'),
            'open_requests_count' => $this->whenCounted('openTickets'),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'maintenance_logs' => MaintenanceLogResource::collection($this->whenLoaded('maintenanceLogs')),
        ];
    }
}
