<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClientStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClientRequest;
use App\Models\Client;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Note;
use App\Models\Reminder;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Tag;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Website;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Client::class);

        [$sort, $direction] = $this->sorting($request, ['company_name', 'status', 'priority', 'start_date', 'created_at']);

        $clients = Client::query()
            ->withCount(['websites', 'services'])
            ->when($request->query('search'), function ($query, $search): void {
                $query->where(fn ($query) => $query
                    ->whereLike('company_name', "%{$search}%")
                    ->orWhereLike('vat_number', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('phone', "%{$search}%")
                    ->orWhereHas('websites', fn ($query) => $query->whereLike('domain', "%{$search}%")));
            })
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('priority'), fn ($query, $priority) => $query->where('priority', $priority))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Clients/Index', [
            'clients' => $clients,
            'filters' => [
                ...$request->only(['search', 'status', 'priority']),
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        return redirect()->route('admin.clients.show', Client::create($request->validated()));
    }

    public function show(Request $request, Client $client): Response
    {
        $this->authorize('view', $client);

        $client->load($this->sections($request));

        return Inertia::render('Admin/Clients/Show', [
            'client' => $client,
            'allTags' => Tag::query()->orderBy('name')->get(['id', 'name']),
            'serviceTypes' => ServiceType::query()->orderBy('name')->get(['id', 'name', 'category']),
            'assignableUsers' => User::query()->activeStaff()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return back();
    }

    public function archive(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        $client->update(['status' => ClientStatus::Archived]);
        $this->audit->recordChanges('client.archived', $client, $client->company_name, ['status']);

        return back();
    }

    /**
     * Ends the access of everybody at this client and takes the client out
     * of the lists. Websites, services, requests and invoices stay, because
     * they are the history of the business and part of it has to be kept.
     */
    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        DB::transaction(function () use ($client): void {
            $client->users()->update(['is_active' => false]);
            $client->delete();
            $this->audit->record('client.removed', $client, $client->company_name);
        });

        return redirect()->route('admin.clients.index');
    }

    public function attachTag(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $validated = $request->validate(['name' => ['required', 'string', 'max:50']]);

        $client->tags()->syncWithoutDetaching(Tag::query()->firstOrCreate($validated));

        return back();
    }

    public function detachTag(Client $client, Tag $tag): RedirectResponse
    {
        $this->authorize('update', $client);

        $client->tags()->detach($tag);

        return back();
    }

    /**
     * The client page collects records of nearly every module. A section is
     * loaded only for people who may also open the page of that module.
     *
     * @return array<int|string, mixed>
     */
    private function sections(Request $request): array
    {
        $gated = [
            Website::class => ['websites' => fn ($query) => $query->orderBy('name')],
            Service::class => ['services' => fn ($query) => $query->with('serviceType')->orderBy('expiration_date')],
            Ticket::class => ['tickets' => fn ($query) => $query->with('assignedTo:id,name')->latest()],
            Note::class => ['notes' => fn ($query) => $query->with(['author:id,name,client_id', 'website:id,domain'])->latest()],
            Reminder::class => ['reminders' => fn ($query) => $query->with('assignedTo:id,name')->orderBy('remind_at')],
            Task::class => ['tasks' => fn ($query) => $query->with('assignedTo:id,name')->latest()],
            Invoice::class => ['invoices' => fn ($query) => $query->latest('issue_date')],
            Document::class => ['documents' => fn ($query) => $query->with(['file', 'uploadedBy:id,name'])->latest()],
        ];

        $sections = [
            'tags',
            'contacts' => fn ($query) => $query
                ->with('user:id,name,email,locale,is_active,email_verified_at,last_login_at')
                ->orderByDesc('is_primary')
                ->orderBy('id'),
            'activityLogs' => fn ($query) => $query->with('actor:id,name')->latest('created_at')->latest('id')->limit(50),
        ];

        foreach ($gated as $model => $relation) {
            if ($request->user()->can('viewAny', $model)) {
                $sections += $relation;
            }
        }

        return $sections;
    }
}
