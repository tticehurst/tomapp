<?php

use App\Http\Controllers\Admin\AdminFoghornController;
use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminRoomController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ComputerController;
use App\Http\Controllers\LockController;
use App\Http\Controllers\Profile\ProfileUserController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoomFoghornController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SetupController;
use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Log;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [RoomController::class, 'index'])->name('welcome')->middleware(['auth', 'verified']);
// Rooms and their computers. Who may alert or lock is checked by RoomPolicy.
Route::middleware(['auth', 'verified'])->group(fn () => [
    Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show'),
    Route::get('/rooms/{room}/computers/{computer}', [ComputerController::class, 'show'])->name('rooms.computer'),

    Route::post('/rooms/{room}/foghorn/alert', [RoomFoghornController::class, 'alert'])
        ->middleware('throttle:20,1')->name('rooms.foghorn.alert'),
    Route::post('/rooms/{room}/foghorn/lock', [RoomFoghornController::class, 'lock'])
        ->middleware('throttle:20,1')->name('rooms.foghorn.lock'),
    Route::post('/rooms/{room}/computers/{computer}/alert', [RoomFoghornController::class, 'alert'])
        ->middleware('throttle:20,1')->name('rooms.computer.alert'),
    Route::post('/rooms/{room}/computers/{computer}/lock', [RoomFoghornController::class, 'lock'])
        ->middleware('throttle:20,1')->name('rooms.computer.lock'),
]);

// Foghorn: send, history, locks, schedules.
Route::middleware(['auth', 'verified', 'permission:access alerts'])->group(fn () => [
    Route::get('/alerts', [AlertController::class, 'create'])->name('alerts.create'),
    Route::post('/alerts', [AlertController::class, 'store'])->middleware('throttle:20,1')->name('alerts.store'),
    Route::post('/alerts/lock', [AlertController::class, 'lock'])->middleware('throttle:20,1')->name('alerts.lock'),
    Route::get('/alerts/history', [AlertController::class, 'index'])->name('alerts.index'),
    Route::get('/alerts/history/{action}', [AlertController::class, 'show'])->name('alerts.show'),
    Route::post('/alerts/history/{action}/recall', [AlertController::class, 'recall'])->name('alerts.recall'),

    Route::get('/locks', [LockController::class, 'index'])->name('locks.index'),
    Route::post('/locks/{action}/unlock', [LockController::class, 'unlock'])->middleware('throttle:20,1')->name('locks.unlock'),
]);

Route::middleware(['auth', 'verified', 'permission:alerts:schedule'])->group(fn () => [
    Route::get('/alerts/schedules', [ScheduleController::class, 'index'])->name('schedules.index'),
    Route::post('/alerts/schedules', [ScheduleController::class, 'store'])->middleware('throttle:20,1')->name('schedules.store'),
    Route::post('/alerts/schedules/{action}/toggle', [ScheduleController::class, 'toggle'])->name('schedules.toggle'),
    Route::post('/alerts/schedules/{action}/run', [ScheduleController::class, 'run'])->middleware('throttle:20,1')->name('schedules.run'),
    Route::delete('/alerts/schedules/{action}', [ScheduleController::class, 'destroy'])->name('schedules.destroy'),
]);

Route::get('/setup', [SetupController::class, 'index'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
Route::post('/setup/test-ldap', [SetupController::class, 'testLdap'])->middleware('throttle:10,1')->name('setup.test-ldap');

Route::get('/email/verify', fn () => view('auth.verify-email'))
    ->middleware(['auth'])->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', fn (EmailVerificationRequest $request) => tap(
    redirect()->route('welcome')->with('success', 'Your email address has been verified.'),
    $request->fulfill(...),
))->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();

    return back()->with('success', 'Verification link sent!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::middleware('guest')->group(fn () => [
    Route::get('/login', [LoginController::class, 'index'])->name('login'),
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login'),
]);

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

Route::middleware(['auth', 'verified', 'role_or_permission:admin|access admin'])->group(fn () => [
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin'),
    Route::get('/admin/logs', [AdminLogController::class, 'index'])->name('logs'),
    Route::patch('admin/settings', [AdminSettingController::class, 'update'])
        ->name('admin.settings.update'),

    Route::patch('admin/ldap', [AdminSettingController::class, 'updateLdap'])
        ->name('admin.ldap.update'),

    Route::post('admin/rooms/import', [AdminRoomController::class, 'import'])
        ->name('admin.rooms.import'),
    Route::patch('admin/rooms/{room}/active', [AdminRoomController::class, 'updateActive'])
        ->name('admin.rooms.active'),
    Route::patch('admin/rooms/{room}/managers', [AdminRoomController::class, 'updateManagers'])
        ->name('admin.rooms.managers'),

    Route::patch('admin/foghorn', [AdminFoghornController::class, 'update'])
        ->name('admin.foghorn.update'),
    Route::delete('admin/foghorn', [AdminFoghornController::class, 'destroy'])
        ->name('admin.foghorn.destroy'),

    Route::resource('admin/user', AdminUserController::class)
        ->only(['edit', 'destroy'])
        ->names('admin.user'),

    Route::patch('admin/user/{user}/roles', [AdminUserController::class, 'updateRoles'])
        ->name('admin.user.roles'),

    Route::get('/register', [RegisterController::class, 'index'])->name('register'),
    Route::post('/register', [RegisterController::class, 'store']),
]);

Route::middleware(['auth', 'verified', 'role_or_permission:admin|access admin'])->group(fn () => [
    Route::patch('admin/user/{user}/rooms', [AdminUserController::class, 'updateRooms'])
        ->name('admin.user.rooms'),
]);

Route::middleware(['auth', 'verified', 'permission:access inventory'])->group(fn () => [
    Route::get('/inventory', fn () => view('inventory.inventory'))->name('inventory'),
]);

Route::middleware(['auth', 'verified', 'permission:access reports'])->group(fn () => [
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index'),
    Route::post('/reports/{report}', [ReportsController::class, 'generate'])->name('reports.generate'),
]);

Route::middleware(['auth', 'verified'])->group(fn () => [
    Route::get('/profile', [ProfileUserController::class, 'show'])->name('profile'),
    Route::patch('/profile/{user}', [ProfileUserController::class, 'update'])->name('profile.update'),
]);

if (app()->isLocal()) {
    Route::middleware(['auth', 'role_or_permission:admin|access admin'])->group(function (): void {
        Route::get('/debug/db', fn () => [
            'db_database' => config('database.connections.sqlite.database'),
            'session_driver' => config('session.driver'),
            'can_write' => is_writable(dirname(config('database.connections.sqlite.database'))),
        ]);

        Route::get('/debug/opcache', fn () => [
            'opcache_enabled' => function_exists('opcache_get_status') && opcache_get_status()['opcache_enabled'],
            'opcache_cache_full' => function_exists('opcache_get_status') && opcache_get_status()['cache_full'],
        ]);

        Route::get('/debug/logs', fn () => Log::all());

        Route::get('/debug/ldap/users', fn () => LdapUser::all()->map(fn ($user) => [
            'name' => $user->getName(),
            'mail' => $user->getFirstAttribute('mail'),
            'department' => $user->getFirstAttribute('department'),
            'title' => $user->getFirstAttribute('title'),
            'names' => [
                'cn' => $user->getFirstAttribute('cn'),
                'uid' => $user->getFirstAttribute('uid'),
                'samaccountname' => $user->getFirstAttribute('samaccountname'),
                'name' => $user->getFirstAttribute('name'),
            ],
        ]));

        Route::get('/debug/ldap/rooms', fn () => DomainController::first()->getRooms());

        Route::get('/debug/ldap', fn () => json_decode(
            json_encode(DomainController::first()->query()->get(), JSON_INVALID_UTF8_SUBSTITUTE),
            true
        ));
    });
}
