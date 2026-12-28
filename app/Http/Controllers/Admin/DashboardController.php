<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClientStatus;
use App\Enums\ServiceStatus;
use App\Enums\TaskStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Service;
use App\Models\Task;
use App\Models\Ticket;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $openTickets = Ticket::query()->whereIn('status', TicketStatus::open());
        $openTasks = Task::query()->whereIn('status', TaskStatus::open());

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'active_clients' => Client::query()->where('status', ClientStatus::Active)->count(),
                'open_tickets' => $openTickets->count(),
                'tasks_due_today' => $openTasks->clone()->whereDate('due_date', today())->count(),
                'overdue_tasks' => $openTasks->clone()->whereDate('due_date', '<', today())->count(),
                'upcoming_renewals' => Service::query()
                    ->where('status', ServiceStatus::Active)
                    ->whereBetween('expiration_date', [today(), today()->addDays(30)])
                    ->count(),
            ],
            'openTickets' => $openTickets->clone()
                ->with('client:id,company_name')
                ->mostUrgentFirst()
                ->oldest()
                ->limit(8)
                ->get(),
            'openTasks' => $openTasks->clone()
                ->with('client:id,company_name')
                ->mostUrgentFirst()
                ->oldest('due_date')
                ->limit(8)
                ->get(),
            'activity' => ActivityLog::query()
                ->with(['actor:id,name', 'client:id,company_name'])
                ->latest('created_at')
                ->latest('id')
                ->limit(15)
                ->get()
                ->map(fn (ActivityLog $entry) => [
                    'id' => $entry->id,
                    'description' => $entry->description,
                    'client' => $entry->client->company_name,
                    'actor' => $entry->actor?->name,
                    'created_at' => $entry->created_at,
                    'url' => $entry->entity_type === 'ticket'
                        ? route('admin.tickets.show', $entry->entity_id)
                        : route('admin.clients.show', $entry->client_id),
                ]),
        ]);
    }
}
