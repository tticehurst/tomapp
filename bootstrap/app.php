<?php

use App\Http\Middleware\AccessLevel;
use App\Http\Middleware\EnsureLDAP;
use App\Http\Middleware\LogRoute;
use App\Http\Middleware\Setup;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'access' => AccessLevel::class,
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
