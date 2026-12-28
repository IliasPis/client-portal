<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Support\Facades\Notification;

/**
 * The two directions of every notification: something happened that the
 * team should know, or something the people of a client should know.
 */
class NotificationDispatcher
{
    /** @param  array<string, mixed>  $params */
    public function notifyStaff(string $event, array $params = [], ?string $path = null): void
    {
        Notification::send(User::query()->activeStaff()->get(), new PortalNotification($event, $params, $path));
    }

    /**
     * Reaches the active contacts of the client who hold the right this
     * kind of event needs. A participant, such as the person who opened the
     * request, is told in any case.
     *
     * @param  array<string, mixed>  $params
     */
    public function notifyClient(
        int $clientId,
        string $event,
        array $params = [],
        ?string $path = null,
        ?User $participant = null,
    ): void {
        $recipients = User::query()
            ->where('client_id', $clientId)
            ->where('is_active', true)
            ->with(['clientContact', 'roles'])
            ->get()
            ->filter(fn (User $user) => $user->is($participant) || $user->mayReceive($event));

        Notification::send($recipients, new PortalNotification($event, $params, $path));
    }
}
