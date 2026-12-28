<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/** A password reset and an invitation are the same step with another link. */
trait SetsPassword
{
    /** @param  (Closure(User): mixed)|null  $then */
    protected function setPassword(Request $request, string $broker, ?Closure $then = null): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::broker($broker)->reset(
            $credentials,
            function (User $user, string $password) use ($then): void {
                $user->forceFill([
                    'password' => $password,
                    // Ends every session that was kept with "remember me".
                    'remember_token' => Str::random(60),
                ])->save();

                $then?->__invoke($user);
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            // One message for a wrong address and an expired link.
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        return redirect()->route('login')->with('status', __('passwords.reset'));
    }
}
