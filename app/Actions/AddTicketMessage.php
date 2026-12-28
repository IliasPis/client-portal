<?php

namespace App\Actions;

use App\Enums\TicketMessageType;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FileUploadService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class AddTicketMessage
{
    public function __construct(
        private readonly FileUploadService $files,
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
    ) {}

    /** @param  list<UploadedFile>  $attachments */
    public function handle(
        Ticket $ticket,
        User $author,
        TicketMessageType $type,
        string $body,
        array $attachments = [],
    ): TicketMessage {
        return DB::transaction(function () use ($ticket, $author, $type, $body, $attachments): TicketMessage {
            $message = $ticket->messages()->create([
                'author_user_id' => $author->id,
                'body' => $body,
                'message_type' => $type,
            ]);

            foreach ($attachments as $upload) {
                $message->attachments()->create([
                    'file_id' => $this->files->store($upload, $author, 'tickets')->id,
                ]);
            }

            match ($type) {
                TicketMessageType::ClientMessage => $this->clientWrote($ticket),
                TicketMessageType::StaffReply => $this->teamAnswered($ticket),
                // Nobody outside the team learns that a note was written.
                TicketMessageType::InternalNote => null,
            };

            return $message;
        });
    }

    private function clientWrote(Ticket $ticket): void
    {
        // The team may have removed the request from its lists while the
        // client could still see it. An answer brings it back.
        if ($ticket->trashed()) {
            $ticket->restore();
        }

        $params = $this->params($ticket);

        $this->activity->record($ticket->client_id, 'ticket.message', $params, $ticket, $ticket->website_id);
        $this->notifications->notifyStaff(
            'ticket.message',
            $params,
            route('admin.tickets.show', $ticket, absolute: false),
        );
    }

    private function teamAnswered(Ticket $ticket): void
    {
        if ($ticket->first_response_at === null) {
            $ticket->update(['first_response_at' => now()]);
        }

        $params = $this->params($ticket);

        $this->activity->record($ticket->client_id, 'ticket.reply', $params, $ticket, $ticket->website_id);
        $this->notifications->notifyClient(
            $ticket->client_id,
            'ticket.reply',
            $params,
            route('client.requests.show', $ticket, absolute: false),
            $ticket->createdBy,
        );
    }

    /** @return array<string, mixed> */
    private function params(Ticket $ticket): array
    {
        return [
            'number' => $ticket->id,
            'title' => $ticket->title,
            'client' => $ticket->client->company_name,
        ];
    }
}
