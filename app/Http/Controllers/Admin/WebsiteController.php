<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WebsiteRequest;
use App\Models\Client;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WebsiteController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Website::class);

        [$sort, $direction] = $this->sorting($request, ['name', 'domain', 'status', 'ssl_expires_at', 'created_at']);

        $websites = Website::query()
            ->with('client:id,company_name')
            ->withCount('services')
            ->when($request->query('search'), function ($query, $search): void {
                $query->where(fn ($query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('domain', "%{$search}%")
                    ->orWhereHas('client', fn ($query) => $query->whereLike('company_name', "%{$search}%")));
            })
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Websites/Index', [
            'websites' => $websites,
            'filters' => [...$request->only(['search', 'status']), 'sort' => $sort, 'direction' => $direction],
            'clients' => Client::query()->orderBy('company_name')->get(['id', 'company_name']),
        ]);
    }

    public function store(WebsiteRequest $request): RedirectResponse
    {
        Website::create($request->validated());

        return back();
    }

    public function show(Website $website): Response
    {
        $this->authorize('view', $website);

        $website->load([
            'client:id,company_name',
            'services' => fn ($query) => $query->with('serviceType')->orderBy('expiration_date'),
            'maintenanceLogs' => fn ($query) => $query->with(['items', 'performedBy:id,name']),
            'notes' => fn ($query) => $query->with('author:id,name,client_id')->latest(),
        ]);

        return Inertia::render('Admin/Websites/Show', ['website' => $website]);
    }

    public function update(WebsiteRequest $request, Website $website): RedirectResponse
    {
        $website->update($request->validated());

        return back();
    }

    /**
     * By default the website disappears only from the lists of the team. The
     * client keeps seeing it until "also for the client" is ticked, and then
     * it is deleted for good. Services, requests, documents and invoices
     * follow the same rule.
     */
    public function destroy(Request $request, Website $website): RedirectResponse
    {
        $this->authorize('delete', $website);

        $request->boolean('also_for_client') ? $website->forceDelete() : $website->delete();

        return redirect()->route('admin.websites.index');
    }
}
