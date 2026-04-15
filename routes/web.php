<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Profile\ProfileUserController;
use App\Http\Controllers\SetupController;
use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Log;
use Illuminate\Support\Facades\Route;
use LdapRecord\Connection;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/setup', [SetupController::class, 'index'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
Route::post('/setup/test-ldap', [SetupController::class, 'testLdap'])->name('setup.test-ldap');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    // Route::get('/register', [RegisterController::class, 'index'])->name('register');
    // Route::post('/register', [RegisterController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

Route::middleware(['auth', 'access:admin'])->group(function () {
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin');
    Route::get('/admin/logs', function () {
        $logs = Log::with('actor')->latest()->paginate(10);

        return view('admin.logs.logs', compact('logs'));
    })->name('logs');

    Route::resource('admin/user', AdminUserController::class)
        ->only(['edit', 'update', 'destroy'])
        ->names('admin.user');
});

Route::middleware(['auth', 'access:inventory'])->group(function () {
    Route::get('/inventory', function () {
        return view('inventory.inventory');
    })->name('inventory');
});

Route::middleware(['auth', 'access:tickets'])->group(function () {
    Route::get('/tickets', function () {
        return view('tickets.tickets');
    })->name('tickets');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileUserController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileUserController::class, 'update'])->name('profile.update');
});

if (! app()->isProduction()) {
    Route::get('/debug/db', function () {
        return [
            'db_database' => config('database.connections.sqlite.database'),
            'session_driver' => config('session.driver'),
            'can_write' => is_writable(dirname(config('database.connections.sqlite.database'))),
        ];
    });

    Route::get('/debug/opcache', function () {
        return [
            'opcache_enabled' => function_exists('opcache_get_status') && opcache_get_status()['opcache_enabled'],
            'opcache_cache_full' => function_exists('opcache_get_status') && opcache_get_status()['cache_full'],
        ];
    });
    Route::get('/debug/logs', function () {
        return Log::all();
    });
    Route::get('/debug/ldap/users', function () {
        $users = LdapUser::all();

        return $users->map(fn ($user) => [
            'name' => $user->getName(),
            'username' => $user->getFirstAttribute('samaccountname'),
            'email' => $user->getFirstAttribute('mail'),
            'department' => $user->getFirstAttribute('department'),
            'title' => $user->getFirstAttribute('title'),
            'enabled' => ! $user->isDisabled(),
        ]);
    });
    Route::get('/debug/ldap', function () {
        $controllers = DomainController::all();

        return $controllers->map(function ($dc) {
            try {
                $connection = new Connection([
                    'hosts' => [$dc->ip_address],
                    'port' => $dc->port,
                    'base_dn' => $dc->domain_name,
                    'username' => $dc->username,
                    'password' => $dc->password,
                    'use_ssl' => $dc->use_ssl,
                    'use_tls' => $dc->use_tls,
                    'options' => $dc->skip_certificate_verification ? [
                        LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER,
                    ] : [],
                ]);

                $connection->connect();

                $results = $connection->query()->get();
                $clean = json_decode(
                    json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE),
                    true
                );

                return [
                    'domain_controller' => $dc->domain_name,
                    'ip' => $dc->ip_address,
                    'port' => $dc->port,
                    'use_ssl' => $dc->use_ssl,
                    'use_tls' => $dc->use_tls,
                    'skip_cert' => $dc->skip_certificate_verification,
                    'status' => 'connected',
                    'entries' => $clean,
                ];
            } catch (Exception $e) {
                return [
                    'domain_controller' => $dc->domain_name,
                    'ip' => $dc->ip_address,
                    'port' => $dc->port,
                    'use_ssl' => $dc->use_ssl,
                    'use_tls' => $dc->use_tls,
                    'skip_cert' => $dc->skip_certificate_verification,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
            }
        });
    });
}
