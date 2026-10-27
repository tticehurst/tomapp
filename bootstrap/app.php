<?php

use App\Http\Middleware\EnsureLDAP;
use App\Http\Middleware\LogRoute;
use App\Http\Middleware\Setup;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: array_filter(
                array_map(
                    'trim',
                    explode(',', env('TRUSTED_PROXIES', ''))
                )
            ),
            headers: Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'setup' => Setup::class,
            'logRoute' => LogRoute::class,
            'ldap' => EnsureLDAP::class,
        ]);

        $middleware->web(append: [
            'setup',
            'logRoute',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
