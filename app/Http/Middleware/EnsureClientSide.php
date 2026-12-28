<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientSide
{
    /**
     * Keeps /portal for the people of a client and sends staff to their own
     * dashboard.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->isClientSide()) {
            return $next($request);
        }

        abort_unless($request->user()->isStaff(), 403);

        return redirect()->route('admin.dashboard');
    }
}
