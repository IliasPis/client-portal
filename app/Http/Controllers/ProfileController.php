<?php

namespace App\Http\Controllers;

use App\Enums\ContactRight;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /** Topics a client can switch off for email. */
    private const TOPICS = ['ticket', 'task', 'note', 'invoice', 'document', 'maintenance'];

    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'status' => session('status'),
            'emailVerified' => $request->user()->hasVerifiedEmail(),
            'emailTopics' => $this->emailTopics($request->user()),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user()->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('profile.edit');
    }

    public function updateEmailTopics(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isClientSide(), 403);

        $rules = array_fill_keys(self::TOPICS, ['sometimes', 'boolean']);

        $request->user()->update([
            'notification_preferences' => array_map(
                boolval(...),
                [...$this->emailTopics($request->user()), ...$request->validate($rules)],
            ),
        ]);

        return back();
    }

    /**
     * Only topics this person can receive at all. Staff get every email and
     * have nothing to choose.
     *
     * @return array<string, bool>
     */
    private function emailTopics(User $user): array
    {
        if (! $user->isClientSide()) {
            return [];
        }

        $topics = array_filter(self::TOPICS, fn (string $topic) => $topic === 'ticket'
            || ContactRight::forEvent($topic) === null
            || $user->hasContactRight(ContactRight::forEvent($topic)));

        return array_combine($topics, array_map($user->wantsEmailAbout(...), $topics));
    }
}
