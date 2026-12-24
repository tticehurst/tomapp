<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureLDAP
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // This gate expects an authenticated request and narrows access to directory-backed accounts.
        if (Auth::user()->ldap) {
            return $next($request);
        } else {
            abort(403, "You do not have permission to access this section.");
        }
    }
}
