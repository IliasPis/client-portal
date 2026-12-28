<?php

namespace App\Actions;

use App\Enums\TaskStatus;
use App\Enums\TicketMessageType;
use App\Enums\TicketStatus;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\PortalNotification;
use App\Services\ActivityLogger;
use App\Services\FileUploadService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Everything that happens when a client sends a request: the ticket, its
 * first message with the attachments, the task for the team and the
 * notices. Either all of it is saved or none of it.
 */
class OpenRequest
{
    public function __construct(
        private readonly FileUploadService $files,
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $attachments
     */
    public function handle(User $contact, array $data, array $attachments = []): Ticket
    {
        return DB::transaction(function () use ($contact, $data, $attachments): Ticket {
            $ticket = Ticket::create([
                ...$data,
                'client_id' => $contact->client_id,
                'created_by_user_id' => $contact->id,
                'status' => TicketStatus::New,
            ]);

            $message = $ticket->messages()->create([
                'author_user_id' => $contact->id,
                'body' => $data['description'],
                'message_type' => TicketMessageType::ClientMessage,
            ]);

            foreach ($attachments as $upload) {
                $message->attachments()->create([
                    'file_id' => $this->files->store($upload, $contact, 'tickets')->id,
                ]);
            }

            $params = ['title' => $ticket->title, 'client' => $contact->client->company_name];

            $this->activity->record($ticket->client_id, 'ticket.created', $params, $ticket, $ticket->website_id);
            $this->notifications->notifyStaff(
                'ticket.created',
                $params,
                route('admin.tickets.show', $ticket, absolute: false),
            );
            // The person who wrote the request gets a receipt. Colleagues
            // see it in the activity list.
            $contact->notify(new PortalNotification(
                'ticket.received',
                $params,
                route('client.requests.show', $ticket, absolute: false),
            ));

            if ($ticket->category?->creates_task) {
                $this->createTask($ticket);
            }

            return $ticket;
        });
    }

    /**
     * Categories marked with creates_task ask for work and not for an
     * answer. The task is visible to the client from the first moment.
     */
    private function createTask(Ticket $ticket): void
    {
        $task = Task::create([
            'client_id' => $ticket->client_id,
            'website_id' => $ticket->website_id,
            'related_ticket_id' => $ticket->id,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'priority' => $ticket->priority,
            'status' => TaskStatus::Todo,
            'client_visible' => true,
        ]);

        $this->activity->record(
            $task->client_id,
            'task.created',
            ['title' => $task->title],
            $task,
            $task->website_id,
        );
    }
}
