<?php

namespace App\Http\Middleware;

use App\Models\Meta;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
        // Setup completion is cached indefinitely; SetupController clears this after the transaction commits.
        $setupDone = Cache::rememberForever("setup_complete", fn() => (bool) Meta::get("setup_complete", 0));

        if (!$setupDone && !$request->routeIs("setup", "setup.store", "setup.test-ldap")) {
            return redirect()->route("setup");
        }

        if ($setupDone && $request->routeIs("setup.test-ldap")) {
            $user = $request->user();

            if (!($user instanceof User) || (!$user->hasRole("admin") && !$user->can("access admin"))) {
                return redirect()->route("welcome");
            }
        }

        if ($setupDone && $request->routeIs("setup", "setup.store")) {
            return redirect()->route("welcome");
        }

        return $next($request);
    }
}
