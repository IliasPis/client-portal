<?php

namespace App\Http\Resources\Client;

use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TicketMessage */
class TicketMessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'type' => $this->message_type,
            'author' => $this->author ? new PersonResource($this->author) : null,
            'files' => $this->attachments->map(
                fn (TicketAttachment $attachment) => new FileResource($attachment->file),
            ),
            'created_at' => $this->created_at,
        ];
    }
}
