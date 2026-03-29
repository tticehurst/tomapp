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
    public function handle(Request $request, Closure $next, int $level): Response
    {
        $userLevel = Auth::user()->accessLevel->generic_level ?? 8;
        if ($userLevel > $level) {
            abort(403);
        }

        return $next($request);
    }
}
