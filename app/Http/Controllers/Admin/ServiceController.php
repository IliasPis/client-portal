<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Website;
use App\Services\AuditLogger;
use App\Services\ServiceDetailSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function __construct(
        private readonly ServiceDetailSynchronizer $details,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Service::class);

        [$sort, $direction] = $this->sorting(
            $request,
            ['expiration_date', 'name', 'status', 'client_price', 'created_at'],
        );

        $services = Service::query()
            ->with([
                'client:id,company_name', 'website:id,domain', 'serviceType',
                'hostingDetail', 'domainDetail', 'maintenanceDetail', 'licenseDetail',
            ])
            ->when($request->query('search'), function ($query, $search): void {
                $query->where(fn ($query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereHas('client', fn ($query) => $query->whereLike('company_name', "%{$search}%"))
                    ->orWhereHas('website', fn ($query) => $query->whereLike('domain', "%{$search}%")));
            })
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('category'), fn ($query, $category) => $query
                ->whereRelation('serviceType', 'category', $category))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Service $service) => $this->withoutHiddenCosts($request, $service));

        return Inertia::render('Admin/Services/Index', [
            'services' => $services,
            'filters' => [
                ...$request->only(['search', 'status', 'category']),
                'sort' => $sort,
                'direction' => $direction,
            ],
            'clients' => Client::query()->orderBy('company_name')->get(['id', 'company_name']),
            'websites' => Website::query()->orderBy('domain')->get(['id', 'client_id', 'domain']),
            'serviceTypes' => ServiceType::query()->orderBy('name')->get(['id', 'name', 'category']),
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $service = Service::create($request->safe()->only((new Service)->getFillable()));

            $this->details->sync($service, $request->validated());
        });

        return back();
    }

    public function show(Request $request, Service $service): Response
    {
        $this->authorize('view', $service);

        $service->load([
            'client:id,company_name', 'website:id,name,domain', 'serviceType.ticketCategories',
            'hostingDetail', 'domainDetail', 'maintenanceDetail', 'licenseDetail',
        ]);

        return Inertia::render('Admin/Services/Show', [
            'service' => $this->withoutHiddenCosts($request, $service),
            'websites' => Website::query()->where('client_id', $service->client_id)->orderBy('domain')
                ->get(['id', 'client_id', 'domain']),
            'serviceTypes' => ServiceType::query()->orderBy('name')->get(['id', 'name', 'category']),
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        DB::transaction(function () use ($request, $service): void {
            $service->update($request->safe()->only($service->getFillable()));

            $this->details->sync($service, $request->validated());
            $this->audit->recordChanges(
                'service.price_changed',
                $service,
                $service->name,
                ['client_price', 'internal_cost', 'billing_cycle'],
            );
        });

        return back();
    }

    public function destroy(Request $request, Service $service): RedirectResponse
    {
        $this->authorize('delete', $service);

        $request->boolean('also_for_client') ? $service->forceDelete() : $service->delete();

        return redirect()->route('admin.services.index');
    }

    private function withoutHiddenCosts(Request $request, Service $service): Service
    {
        return $request->user()->can(Permission::ViewServiceCosts)
            ? $service
            : $service->makeHidden('internal_cost');
    }
}
