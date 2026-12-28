<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TicketCategoryRequest;
use App\Models\ServiceType;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;

/** The request categories a client can choose from once they pick a service. */
class TicketCategoryController extends Controller
{
    public function store(TicketCategoryRequest $request, ServiceType $serviceType): RedirectResponse
    {
        $serviceType->ticketCategories()->create([
            ...$request->validated(),
            'sort_order' => (int) $serviceType->ticketCategories()->max('sort_order') + 1,
        ]);

        return back();
    }

    public function update(TicketCategoryRequest $request, TicketCategory $ticketCategory): RedirectResponse
    {
        $ticketCategory->update($request->validated());

        return back();
    }

    public function destroy(TicketCategory $ticketCategory): RedirectResponse
    {
        $this->authorize(Permission::ManageSettings);

        $ticketCategory->delete();

        return back();
    }
}
