<?php

namespace App\Http\Controllers\Client;

use App\Enums\ReminderOwner;
use App\Enums\ReminderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ReminderRequest;
use App\Http\Resources\Client\ReminderResource;
use App\Models\Reminder;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReminderController extends Controller
{
    private const VIEWS = ['upcoming', 'completed', 'all'];

    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Reminder::class);

        $view = $this->choice($request, 'view', self::VIEWS);

        return Inertia::render('Client/Reminders/Index', [
            'reminders' => ReminderResource::collection(
                Reminder::query()
                    ->visibleTo($request->user())
                    ->when($view !== 'all', fn ($query) => $query->where('status', $view))
                    ->orderBy('remind_at')
                    ->get(),
            ),
            'view' => $view,
        ]);
    }

    public function store(ReminderRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $client = $request->user()->client;

            $reminder = Reminder::create([
                ...$request->validated(),
                'client_id' => $client->id,
                'created_by_user_id' => $request->user()->id,
                'owner_type' => ReminderOwner::Client,
            ]);

            $params = ['title' => $reminder->title, 'client' => $client->company_name];

            $this->activity->record($client->id, 'reminder.client', $params, $reminder);
            $this->notifications->notifyStaff(
                'reminder.client',
                $params,
                route('admin.clients.show', $client, absolute: false),
            );
        });

        return back();
    }

    public function update(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->authorize('update', $reminder);

        $reminder->update($request->validate(['status' => ['required', Rule::enum(ReminderStatus::class)]]));

        return back();
    }
}
