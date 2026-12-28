<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffSide
{
    /**
     * Keeps /admin for the team. A client who follows a link to it lands on
     * their own dashboard instead of an error page.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->isStaff()) {
            return $next($request);
        }

        abort_unless($request->user()->isClientSide(), 403);

        return redirect()->route('client.dashboard');
    }
}
