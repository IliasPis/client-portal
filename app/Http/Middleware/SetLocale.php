<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * The language of the account, then the one chosen on the sign-in page,
     * then the best match for the browser.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('portal.locales');
        $chosen = $request->user()?->locale ?? $request->session()->get('locale');

        App::setLocale(in_array($chosen, $supported, true) ? $chosen : $request->getPreferredLanguage($supported));

        return $next($request);
    }
}
