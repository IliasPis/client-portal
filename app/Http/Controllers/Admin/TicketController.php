<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TicketRequest;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FileUploadService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    private const VIEWS = ['open', 'unassigned', 'completed', 'all'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Ticket::class);

        $view = $this->choice($request, 'view', self::VIEWS);

        $tickets = Ticket::query()
            ->with(['client:id,company_name', 'website:id,domain', 'assignedTo:id,name', 'category:id,name'])
            ->when(in_array($view, ['open', 'unassigned']), fn ($query) => $query->whereIn('status', TicketStatus::open()))
            ->when($view === 'unassigned', fn ($query) => $query->whereNull('assigned_to_user_id'))
            ->when($view === 'completed', fn ($query) => $query->whereNotIn('status', TicketStatus::open()))
            ->when($request->query('search'), function ($query, $search): void {
                $query->where(fn ($query) => $query
                    ->whereLike('title', "%{$search}%")
                    ->orWhereHas('client', fn ($query) => $query->whereLike('company_name', "%{$search}%")));
            })
            ->when($request->query('category'), fn ($query, $category) => $query
                ->where('ticket_category_id', (int) $category))
            ->when($request->query('priority'), fn ($query, $priority) => $query->where('priority', $priority))
            ->mostUrgentFirst()
            ->oldest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Tickets/Index', [
            'tickets' => $tickets,
            'filters' => [...$request->only(['search', 'category', 'priority']), 'view' => $view],
            'categories' => TicketCategory::query()
                ->with('serviceType:id,name')
                ->orderBy('service_type_id')
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $messages = $request->user()->can(Permission::ReadInternalMessages) ? 'messages' : 'visibleMessages';

        $ticket->load([
            'client:id,company_name', 'website:id,name,domain', 'service:id,name', 'category:id,name',
            'createdBy:id,name', 'assignedTo:id,name', "{$messages}.author:id,name", "{$messages}.attachments.file",
        ]);

        return Inertia::render('Admin/Tickets/Show', [
            'ticket' => [...$ticket->withoutRelation($messages)->toArray(), 'messages' => $ticket->{$messages}],
            'assignableUsers' => User::query()->activeStaff()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(
        TicketRequest $request,
        Ticket $ticket,
        NotificationDispatcher $notifications,
        ActivityLogger $activity,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $ticket, $notifications, $activity): void {
            $ticket->fill($request->validated());

            if ($ticket->isDirty('status')) {
                $ticket->resolved_at = $ticket->status === TicketStatus::Completed ? now() : null;
                $ticket->closed_at = $ticket->status === TicketStatus::Closed ? now() : null;
            }

            $ticket->save();

            if (! $ticket->wasChanged('status')) {
                return;
            }

            $params = [
                'number' => $ticket->id,
                'title' => $ticket->title,
                'status' => "ticket.{$ticket->status->value}",
            ];

            $activity->record($ticket->client_id, 'ticket.status', $params, $ticket, $ticket->website_id);
            $notifications->notifyClient(
                $ticket->client_id,
                'ticket.status',
                $params,
                route('client.requests.show', $ticket, absolute: false),
                $ticket->createdBy,
            );
        });

        return back();
    }

    public function destroy(Request $request, Ticket $ticket, FileUploadService $files): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        if ($request->boolean('also_for_client')) {
            DB::transaction(function () use ($ticket, $files): void {
                $stored = $ticket->messages()->with('attachments.file')->get()
                    ->flatMap->attachments->pluck('file');

                $ticket->forceDelete();
                $stored->each($files->delete(...));
            });
        } else {
            $ticket->delete();
        }

        return redirect()->route('admin.tickets.index');
    }
}
