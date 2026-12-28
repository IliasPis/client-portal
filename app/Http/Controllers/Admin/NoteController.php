<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NoteVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NoteRequest;
use App\Models\Note;
use App\Services\ActivityLogger;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NoteController extends Controller
{
    public function __invoke(
        NoteRequest $request,
        NotificationDispatcher $notifications,
        ActivityLogger $activity,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $notifications, $activity): void {
            $note = Note::create([
                ...$request->validated(),
                'author_user_id' => $request->user()->id,
            ]);

            if ($note->visibility !== NoteVisibility::Shared) {
                return;
            }

            $activity->record($note->client_id, 'note.shared', [], $note, $note->website_id);
            $notifications->notifyClient(
                $note->client_id,
                'note.shared',
                ['excerpt' => Str::limit($note->body, 120)],
                route('client.notes.index', absolute: false),
            );
        });

        return back();
    }
}
