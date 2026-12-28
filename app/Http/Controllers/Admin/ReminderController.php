<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReminderOwner;
use App\Enums\ReminderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReminderRequest;
use App\Models\Client;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReminderController extends Controller
{
    private const VIEWS = ['upcoming', 'completed', 'all'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Reminder::class);

        $view = $this->choice($request, 'view', self::VIEWS);

        $reminders = Reminder::query()
            ->with(['client:id,company_name', 'assignedTo:id,name', 'createdBy:id,name'])
            ->when($view !== 'all', fn ($query) => $query->where('status', $view))
            ->orderBy('remind_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Reminders/Index', [
            'reminders' => $reminders,
            'view' => $view,
            'clients' => Client::query()->orderBy('company_name')->get(['id', 'company_name']),
            'assignableUsers' => User::query()->activeStaff()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(ReminderRequest $request): RedirectResponse
    {
        Reminder::create([
            ...$request->validated(),
            'created_by_user_id' => $request->user()->id,
            'owner_type' => ReminderOwner::Staff,
        ]);

        return back();
    }

    public function update(Request $request, Reminder $reminder): RedirectResponse
    {
        $this->authorize('update', $reminder);

        $reminder->update($request->validate(['status' => ['required', Rule::enum(ReminderStatus::class)]]));

        return back();
    }

    public function destroy(Reminder $reminder): RedirectResponse
    {
        $this->authorize('delete', $reminder);

        $reminder->delete();

        return back();
    }
}
