<?php

namespace App\Http\Resources\Client;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Document */
class DocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'description' => $this->description,
            'website' => $this->website?->domain,
            'file' => new FileResource($this->file),
            'created_at' => $this->created_at,
        ];
    }
}
