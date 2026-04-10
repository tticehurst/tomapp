<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Setup
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $setupDone = User::count() > 0; // or your real condition
        // $setupDone = false;

        if (! $setupDone && ! $request->routeIs('setup')) {
            return redirect()->route('setup');
        }

        if ($setupDone && $request->routeIs('setup')) {
            return redirect()->route('welcome');
        }

        return $next($request); // ← was missing, always pass through
    }
}
