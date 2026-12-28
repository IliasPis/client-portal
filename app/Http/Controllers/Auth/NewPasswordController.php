<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\SetsPassword;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    use SetsPassword;

    public function create(Request $request, string $token): Response
    {
        return Inertia::render('Auth/SetPassword', [
            'email' => $request->query('email'),
            'token' => $token,
            'invited' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->setPassword($request, 'users');
    }
}
