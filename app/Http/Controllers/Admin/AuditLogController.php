<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(): Response
    {
        $this->authorize(Permission::ViewAuditLog);

        return Inertia::render('Admin/AuditLog', [
            'entries' => AuditLog::query()->with('actor:id,name')->latest('created_at')->latest('id')->paginate(30),
        ]);
    }
}
