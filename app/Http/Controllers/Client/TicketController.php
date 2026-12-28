<?php

namespace App\Http\Controllers\Client;

use App\Actions\OpenRequest;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\TicketRequest;
use App\Http\Resources\Client\TicketResource;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tickets are called requests on the client side, in the texts and in the address. */
class TicketController extends Controller
{
    private const VIEWS = ['open', 'waiting', 'completed', 'closed', 'all'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Ticket::class);

        $view = $this->choice($request, 'view', self::VIEWS);

        $statuses = match ($view) {
            'open' => TicketStatus::inHand(),
            'waiting' => TicketStatus::waiting(),
            'completed' => [TicketStatus::Completed],
            'closed' => [TicketStatus::Closed, TicketStatus::Cancelled],
            'all' => TicketStatus::cases(),
        };

        return Inertia::render('Client/Requests/Index', [
            'tickets' => Ticket::withTrashed()
                ->visibleTo($request->user())
                ->whereIn('status', $statuses)
                ->with(['website', 'category'])
                ->latest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Ticket $ticket) => new TicketResource($ticket)),
            'view' => $view,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Ticket::class);

        $clientId = $request->user()->client_id;

        return Inertia::render('Client/Requests/Create', [
            'websites' => Website::query()->where('client_id', $clientId)->orderBy('domain')->get(['id', 'domain']),
            'services' => Service::query()->where('client_id', $clientId)->orderBy('name')
                ->get(['id', 'name', 'website_id', 'service_type_id']),
            'categories' => TicketCategory::query()->offeredTo($clientId)->orderBy('sort_order')->orderBy('id')
                ->get(['id', 'service_type_id', 'name']),
        ]);
    }

    public function store(TicketRequest $request, OpenRequest $openRequest): RedirectResponse
    {
        $ticket = $openRequest->handle(
            $request->user(),
            $request->safe()->except('attachments'),
            $request->file('attachments', []),
        );

        return redirect()->route('client.requests.show', $ticket);
    }

    public function show(Ticket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $ticket->load(['website', 'service', 'category', 'visibleMessages.author', 'visibleMessages.attachments.file']);

        return Inertia::render('Client/Requests/Show', [
            'ticket' => new TicketResource($ticket),
        ]);
    }
}
