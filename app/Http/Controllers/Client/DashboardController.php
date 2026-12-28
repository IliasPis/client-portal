<?php

namespace App\Http\Controllers\Client;

use App\Enums\ContactRight;
use App\Enums\InvoiceStatus;
use App\Enums\ServiceStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Client\ActivityResource;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $contact = $request->user();
        $client = $contact->client;

        $activeServices = $client->services()->withTrashed()->where('status', ServiceStatus::Active);

        $nextRenewal = $activeServices->clone()
            ->whereDate('expiration_date', '>=', today())
            ->orderBy('expiration_date')
            ->first(['id', 'name', 'expiration_date']);

        return Inertia::render('Client/Dashboard', [
            'stats' => [
                'active_services' => $activeServices->count(),
                'open_requests' => Ticket::withTrashed()
                    ->visibleTo($contact)
                    ->whereIn('status', TicketStatus::open())
                    ->count(),
                'websites' => $client->websites()->withTrashed()->count(),
                // Null means "not yours to see", which is not the same as zero.
                'outstanding' => $contact->hasContactRight(ContactRight::ViewBilling)
                    ? (float) Invoice::withTrashed()
                        ->where('client_id', $client->id)
                        ->whereIn('status', InvoiceStatus::outstanding())
                        ->sum('total')
                    : null,
            ],
            'nextRenewal' => $nextRenewal ? [
                'name' => $nextRenewal->name,
                'date' => $nextRenewal->expiration_date->toDateString(),
            ] : null,
            'activity' => ActivityResource::collection(
                ActivityLog::query()->visibleTo($contact)->with('actor')->latest('created_at')->latest('id')->limit(10)->get(),
            ),
        ]);
    }
}
