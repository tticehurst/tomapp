<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccessLevel
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        // Check if user is logged in and has an accessLevel record
        $access = Auth::user()?->accessLevel;

        // We check if the specific column (e.g., 'access_inventory') exists and is true
        // We prepend 'access_' if you want to just pass "inventory" as the argument
        $column = "access_{$permission}";

        if (! $access || ! $access->$column) {
            abort(403, 'You do not have permission to access this section.');
        }

        return $next($request);
    }
}
