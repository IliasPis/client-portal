<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * The one address after signing in. It forwards to the dashboard of the
     * right side, so nothing else has to ask which side somebody belongs to.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->isStaff() ? 'admin.dashboard' : 'client.dashboard');
    }
}
