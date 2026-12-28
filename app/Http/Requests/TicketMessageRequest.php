<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use App\Enums\TicketMessageType;
use App\Http\Requests\Concerns\AcceptsAttachments;
use Illuminate\Foundation\Http\FormRequest;

class TicketMessageRequest extends FormRequest
{
    use AcceptsAttachments;

    /**
     * An internal note from somebody who may not write one is refused. To
     * publish it as an ordinary answer instead would show the client a text
     * that was never meant for them.
     */
    public function authorize(): bool
    {
        return $this->user()->can('reply', $this->route('ticket'))
            && ($this->messageType() !== TicketMessageType::InternalNote
                || $this->user()->can(Permission::ReadInternalMessages));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['boolean'],
            ...$this->attachmentRules(),
        ];
    }

    /**
     * Follows from who is writing. A client who sends is_internal gets an
     * ordinary message.
     */
    public function messageType(): TicketMessageType
    {
        return match (true) {
            $this->user()->isClientSide() => TicketMessageType::ClientMessage,
            $this->boolean('is_internal') => TicketMessageType::InternalNote,
            default => TicketMessageType::StaffReply,
        };
    }
}
