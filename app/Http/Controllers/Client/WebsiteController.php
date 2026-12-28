<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\Client\WebsiteResource;
use App\Models\Website;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The lists of the client side include removed records on purpose: the team
 * can clear something from its own lists without taking it from the client.
 */
class WebsiteController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Website::class);

        return Inertia::render('Client/Websites/Index', [
            'websites' => WebsiteResource::collection(
                Website::withTrashed()
                    ->where('client_id', $request->user()->client_id)
                    ->withCount([
                        'services' => fn ($query) => $query->withTrashed(),
                        'openTickets' => fn ($query) => $query->withTrashed()->visibleTo($request->user()),
                    ])
                    ->orderBy('name')
                    ->get(),
            ),
        ]);
    }

    public function show(Request $request, Website $website): Response
    {
        $this->authorize('view', $website);

        $website->load([
            'services' => fn ($query) => $query
                ->withTrashed()
                ->with(['serviceType', 'website'])
                ->orderBy('expiration_date'),
            'maintenanceLogs' => fn ($query) => $query->where('client_visible', true)->with('items'),
        ])->loadCount([
            'openTickets' => fn ($query) => $query->withTrashed()->visibleTo($request->user()),
        ]);

        return Inertia::render('Client/Websites/Show', [
            'website' => new WebsiteResource($website),
        ]);
    }
}
