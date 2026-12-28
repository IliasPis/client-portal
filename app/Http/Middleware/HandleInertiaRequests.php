<?php

namespace App\Http\Middleware;

use App\Enums\ContactRight;
use App\Enums\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => $user ? $this->account($user) : null,
            'locale' => app()->getLocale(),
            'locales' => config('portal.locales'),
            'unreadNotifications' => fn () => $user?->unreadNotifications()->count() ?? 0,
        ];
    }

    /**
     * What the interface has to know about the person who is signed in, and
     * nothing else of the user record.
     *
     * The "can" list only decides which links and buttons are drawn. Every
     * request is checked again on the server.
     *
     * @return array<string, mixed>
     */
    private function account(User $user): array
    {
        $staff = $user->isStaff();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'side' => $staff ? 'staff' : 'client',
            'can' => $staff
                ? array_values(array_filter(
                    array_column(Permission::cases(), 'value'),
                    fn (string $permission) => $user->can($permission),
                ))
                : array_keys(array_filter($user->clientContact?->rights() ?? array_fill_keys(ContactRight::columns(), false))),
        ];
    }
}
