<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /** For this session, and for the account when somebody is signed in. */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(config('portal.locales'))],
        ]);

        $request->session()->put($validated);
        $request->user()?->update($validated);

        return back();
    }
}
