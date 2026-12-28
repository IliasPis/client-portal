<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\ServiceType;
use Inertia\Inertia;
use Inertia\Response;

class ServiceTypeController extends Controller
{
    public function __invoke(): Response
    {
        $this->authorize(Permission::ManageSettings);

        return Inertia::render('Admin/Settings/ServiceTypes', [
            'serviceTypes' => ServiceType::query()
                ->withCount('services')
                ->with('ticketCategories')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
