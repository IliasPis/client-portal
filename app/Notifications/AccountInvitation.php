<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent instead of a password: the person opens the link and chooses their
 * own. The job is encrypted because it carries the token of the link.
 */
class AccountInvitation extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $days = intdiv((int) config('auth.passwords.invitations.expire'), 60 * 24);

        return (new MailMessage)
            ->subject(__('mail.invitation.subject', ['app' => config('app.name')]))
            ->greeting(__('mail.invitation.greeting', ['name' => $user->name]))
            ->line(__('mail.invitation.line'))
            ->action(__('mail.invitation.action'), route('invitation.show', [
                'token' => $this->token,
                'email' => $user->email,
            ]))
            ->line(trans_choice('mail.invitation.expires', $days, ['days' => $days]));
    }
}
