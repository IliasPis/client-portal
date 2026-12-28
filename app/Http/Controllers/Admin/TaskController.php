<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Models\Client;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    private const VIEWS = ['open', 'mine', 'all'];

    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Task::class);

        $view = $this->choice($request, 'view', self::VIEWS);

        $tasks = Task::query()
            ->with(['client:id,company_name', 'assignedTo:id,name'])
            ->when($view !== 'all', fn ($query) => $query->whereIn('status', TaskStatus::open()))
            ->when($view === 'mine', fn ($query) => $query->where('assigned_to_user_id', $request->user()->id))
            ->mostUrgentFirst()
            ->orderBy('due_date')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Tasks/Index', [
            'tasks' => $tasks,
            'view' => $view,
            'clients' => Client::query()->orderBy('company_name')->get(['id', 'company_name']),
            'assignableUsers' => User::query()->activeStaff()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $task = Task::create($request->validated());

            if ($task->client_id !== null) {
                $this->announce($task, 'task.created');
            }
        });

        return back();
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        DB::transaction(function () use ($request, $task): void {
            $task->update($request->validated());

            if (! $task->client_visible) {
                return;
            }

            // For the client a task begins when it becomes visible, however
            // long the team has been working on it.
            if ($task->wasChanged('client_visible')) {
                $this->announce($task, 'task.created');
            } elseif ($task->wasChanged('status')) {
                $this->announce($task, 'task.status', ['status' => "task.{$task->status->value}"]);
            }
        });

        return back();
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $request->boolean('also_for_client') ? $task->forceDelete() : $task->delete();

        return back();
    }

    /** @param  array<string, mixed>  $extra */
    private function announce(Task $task, string $event, array $extra = []): void
    {
        $params = ['title' => $task->title, ...$extra];

        $this->activity->record(
            $task->client_id,
            $event,
            $params,
            $task,
            $task->website_id,
            clientVisible: $task->client_visible,
        );

        if ($task->client_visible) {
            $this->notifications->notifyClient(
                $task->client_id,
                $event,
                $params,
                route('client.tasks.index', absolute: false),
            );
        }
    }
}
