<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MaintenanceLogRequest;
use App\Models\MaintenanceLog;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class MaintenanceLogController extends Controller
{
    public function __invoke(
        MaintenanceLogRequest $request,
        NotificationDispatcher $notifications,
        ActivityLogger $activity,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $notifications, $activity): void {
            $log = MaintenanceLog::create([
                ...$request->safe()->except('items'),
                'performed_by_user_id' => $request->user()->id,
            ]);

            $log->items()->createMany(
                array_map(fn (string $item) => ['item_key' => $item], $request->validated('items')),
            );

            if (! $log->client_visible) {
                return;
            }

            $website = $log->website;
            $params = ['domain' => $website->domain];

            $activity->record($website->client_id, 'maintenance.completed', $params, $log, $website->id);
            $notifications->notifyClient(
                $website->client_id,
                'maintenance.completed',
                $params,
                route('client.websites.show', $website, absolute: false),
            );
        });

        return back();
    }
}
