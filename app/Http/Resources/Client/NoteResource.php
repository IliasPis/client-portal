<?php

namespace App\Http\Resources\Client;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Note */
class NoteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'website' => $this->website?->domain,
            'author' => $this->author ? new PersonResource($this->author) : null,
            'created_at' => $this->created_at,
        ];
    }
}
