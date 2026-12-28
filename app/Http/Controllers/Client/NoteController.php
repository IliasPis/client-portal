<?php

namespace App\Http\Controllers\Client;

use App\Enums\NoteVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\NoteRequest;
use App\Http\Resources\Client\NoteResource;
use App\Models\Note;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Note::class);

        return Inertia::render('Client/Notes/Index', [
            'notes' => NoteResource::collection(
                Note::query()->visibleTo($request->user())->with(['author', 'website'])->latest()->latest('id')->get(),
            ),
        ]);
    }

    public function store(NoteRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $client = $request->user()->client;

            $note = Note::create([
                ...$request->validated(),
                'client_id' => $client->id,
                'author_user_id' => $request->user()->id,
                'visibility' => NoteVisibility::Shared,
            ]);

            $this->activity->record($client->id, 'note.client', [], $note, $note->website_id);
            $this->notifications->notifyStaff(
                'note.client',
                ['client' => $client->company_name, 'excerpt' => Str::limit($note->body, 120)],
                route('admin.clients.show', $client, absolute: false),
            );
        });

        return back();
    }
}
