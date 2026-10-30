<?php

namespace App\Http\Middleware;

use App\Services\LoggerService as Logger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogRoute
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Log the route visit
        // if (Auth::check() && $request->route() && $request->route()->getName()) {
        //     Logger::goToRoute(Auth::user(), $request->route()->getName().' -- '.json_encode($request->all()));
        // }

        return $next($request);
    }
}
