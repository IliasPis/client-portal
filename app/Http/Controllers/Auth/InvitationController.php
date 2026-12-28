<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\SetsPassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    use SetsPassword;

    public function show(Request $request, string $token): Response
    {
        return Inertia::render('Auth/SetPassword', [
            'email' => $request->query('email'),
            'token' => $token,
            'invited' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Whoever holds the link has read the mailbox, which is all a
        // confirmation of the address would prove.
        return $this->setPassword($request, 'invitations', fn (User $user) => $user->markEmailAsVerified());
    }
}
