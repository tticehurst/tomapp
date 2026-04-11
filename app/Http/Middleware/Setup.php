<?php

namespace App\Http\Middleware;

use App\Models\Meta;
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
        $setupDone = App()->environment() === 'testing' ? true : Cache::rememberForever('setup_complete', function () {
            return (bool) Meta::get('setup_complete', 0);
        });

        if (! $setupDone && ! $request->routeIs('setup', 'setup.store', 'setup.test-ldap')) {
            return redirect()->route('setup');
        }

        if ($setupDone && $request->routeIs('setup', 'setup.store', 'setup.test-ldap')) {
            return redirect()->route('welcome');
        }

        return $next($request);
    }
}
