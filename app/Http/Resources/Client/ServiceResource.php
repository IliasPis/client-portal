<?php

namespace App\Http\Resources\Client;

use App\Enums\ContactRight;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * internal_cost and notes_internal are not read here at all. Hiding them in
 * the browser would still have sent them.
 *
 * @mixin Service
 */
class ServiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->serviceType->name,
            'website' => $this->website?->domain,
            'start_date' => $this->start_date?->toDateString(),
            'expiration_date' => $this->expiration_date?->toDateString(),
            'billing_cycle' => $this->billing_cycle,
            'price' => $this->when(
                $request->user()->hasContactRight(ContactRight::ViewBilling),
                $this->client_price,
            ),
            'auto_renewal' => $this->auto_renewal,
            'status' => $this->status,
            'notes' => $this->notes_client,
        ];
    }
}
