<?php

namespace App\Http\Controllers;

use App\Support\EventText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/** The bell of both sides: a notification belongs to a person. */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->notifications()->limit(30)->get()
                ->map(fn (DatabaseNotification $notification) => [
                    'id' => $notification->id,
                    'url' => $notification->data['path'],
                    'read' => $notification->read(),
                    'created_at' => $notification->created_at,
                    ...EventText::notification($notification->data['event'], $notification->data['params']),
                ]),
        );
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
