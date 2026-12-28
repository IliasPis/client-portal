<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\EventText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * One notification for every event of the portal. The event key selects the
 * text and its first part is the topic a client can switch off for email.
 *
 * It is queued and leaves only after the database transaction has been
 * committed, so nobody is told about something that was rolled back.
 */
class PortalNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array<string, mixed>  $params */
    public function __construct(
        public readonly string $event,
        public readonly array $params = [],
        public readonly ?string $path = null,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(User $user): array
    {
        return $user->wantsEmailAbout(Str::before($this->event, '.')) ? ['database', 'mail'] : ['database'];
    }

    /** @return array{event: string, params: array<string, mixed>, path: string|null} */
    public function toArray(User $user): array
    {
        return [
            'event' => $this->event,
            'params' => $this->params,
            'path' => $this->path,
        ];
    }

    public function toMail(User $user): MailMessage
    {
        ['title' => $title, 'body' => $body] = EventText::notification($this->event, $this->params);

        return (new MailMessage)
            ->subject($title)
            ->greeting($title)
            ->lineIf($body !== null, $body)
            ->when($this->path !== null, fn (MailMessage $mail) => $mail->action(__('mail.open'), url($this->path)));
    }
}
