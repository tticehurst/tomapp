<?php

use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Profile\ProfileUserController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SettingControllerLdap;
use App\Http\Controllers\SettingControllerSecurity;
use App\Http\Controllers\SetupController;
use App\Http\Middleware\CheckPermissionFromArray;
use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Log;
use App\Models\SettingCategory;
use App\Services\LoggerService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;

Route::get("/", fn() => view("welcome"))
    ->name("welcome")
    ->middleware(["auth", "verified"]);

Route::get("/setup", [SetupController::class, "index"])->name("setup");
Route::post("/setup", [SetupController::class, "store"])->name("setup.store");
Route::post("/setup/test-ldap", [SetupController::class, "testLdap"])
    ->middleware("throttle:10,1")
    ->name("setup.test-ldap");

Route::get("/email/verify", fn() => view("auth.verify-email"))
    ->middleware(["auth"])
    ->name("verification.notice");

Route::get("/email/verify/{id}/{hash}", function (EmailVerificationRequest $request) {
    $request->fulfill();

    LoggerService::emailVerificationSuccess($request->user());

    return redirect()->route("welcome")->with("success", "Your email address has been verified.");
})
    ->middleware(["auth", "signed"])
    ->name("verification.verify");

Route::post("/email/verification-notification", function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    LoggerService::emailVerificationSent($request->user());
    return back()->with("success", "Verification link sent!");
})
    ->middleware(["auth", "throttle:6,1"])
    ->name("verification.send");

Route::middleware("guest")->group(
    fn() => [
        Route::get("/login", [LoginController::class, "index"])->name("login"),
        Route::get("/two-factor-challenge", [TwoFactorAuthenticatedSessionController::class, "create"])->name(
            "two-factor.login"
        ),
        Route::post("/login", [LoginController::class, "store"])->middleware("throttle:login")
    ]
);

Route::post("/logout", [LoginController::class, "logout"])
    ->name("logout")
    ->middleware("auth");

Route::middleware(["auth", "verified", "permission:access:settings"])->group(
    fn() => [
        Route::get("/settings", [SettingController::class, "index"])->name("settings"),
        Route::patch("/settings", [SettingController::class, "update"])->name("settings.update"),

        Route::middleware(CheckPermissionFromArray::using(SettingCategory::class, "ldap"))->group(
            fn() => [
                Route::get("/settings/ldap", [SettingControllerLdap::class, "index"])->name("settings.ldap"),
                Route::patch("/settings/ldap", [SettingControllerLdap::class, "update"])->name("settings.ldap.update")
            ]
        ),

        Route::middleware(CheckPermissionFromArray::using(SettingCategory::class, "users"))->group(
            fn() => [
                Route::get("/settings/users", [SettingController::class, "index"])->name("settings.users"),
                Route::patch("/settings/users/{user}", [SettingController::class, "update"])->name(
                    "settings.users.update"
                )
            ]
        ),

        Route::get("/settings/{category:slug}", [SettingController::class, "indexCategory"])->name("settings.category")
    ]
);

Route::middleware(["auth", "verified", "permission:access:logs"])->group(
    fn() => [Route::get("/logs", [AdminLogController::class, "index"])->name("logs")]
);

Route::middleware(["auth", "verified", "role_or_permission:admin"])->group(
    fn() => [
        // Route::get("/admin", [AdminUserController::class, "index"])->name("admin"),
        // Route::patch("admin/settings", [AdminSettingController::class, "update"])->name("admin.settings.update"),

        // // Route::patch("admin/ldap", [AdminSettingController::class, "updateLdap"])->name("admin.ldap.update"),

        // Route::resource("admin/user", AdminUserController::class)
        //     ->only(["edit", "destroy"])
        //     ->names("admin.user"),

        // Route::patch("admin/user/{user}/roles", [AdminUserController::class, "updateRoles"])->name("admin.user.roles"),

        Route::get("/register", [RegisterController::class, "index"])->name("register"),
        Route::post("/register", [RegisterController::class, "store"])
    ]
);

Route::middleware(["auth", "verified", "role_or_permission:admin|settings:users"])->group(
    fn() => [
        Route::patch("admin/user/{user}/rooms", [AdminUserController::class, "updateRooms"])->name("admin.user.rooms")
    ]
);

// Route::middleware(["auth", "verified", "permission:access inventory"])->group(
//     fn() => [Route::get("/inventory", fn() => view("inventory.inventory"))->name("inventory")]
// );

Route::middleware(["auth", "verified", "permission:access:reports"])->group(
    fn() => [
        Route::get("/reports", [ReportsController::class, "index"])->name("reports.index"),
        Route::post("/reports/{report}/pdf", [ReportsController::class, "generatePdf"])->name("reports.generate.pdf"),
        Route::post("/reports/{report}/csv", [ReportsController::class, "generateCsv"])->name("reports.generate.csv")
    ]
);

Route::middleware(["auth", "verified"])->group(
    fn() => [
        Route::get("/profile", [ProfileUserController::class, "show"])->name("profile"),
        Route::patch("/profile/{user}", [ProfileUserController::class, "update"])->name("profile.update")
    ]
);

if (app()->isLocal()) {
    Route::get(
        "/debug/db",
        fn() => [
            "db_database" => config("database.connections.sqlite.database"),
            "session_driver" => config("session.driver"),
            "can_write" => is_writable(dirname(config("database.connections.sqlite.database")))
        ]
    );

    Route::get(
        "/debug/opcache",
        fn() => [
            "opcache_enabled" => function_exists("opcache_get_status") && opcache_get_status()["opcache_enabled"],
            "opcache_cache_full" => function_exists("opcache_get_status") && opcache_get_status()["cache_full"]
        ]
    );

    Route::get("/debug/logs", fn() => Log::all());

    Route::get(
        "/debug/ldap/users",
        fn() => LdapUser::all()->map(
            fn($user) => [
                "name" => $user->getName(),
                "mail" => $user->getFirstAttribute("mail"),
                "department" => $user->getFirstAttribute("department"),
                "title" => $user->getFirstAttribute("title"),
                "names" => [
                    "cn" => $user->getFirstAttribute("cn"),
                    "uid" => $user->getFirstAttribute("uid"),
                    "samaccountname" => $user->getFirstAttribute("samaccountname"),
                    "name" => $user->getFirstAttribute("name")
                ]
            ]
        )
    );

    Route::get("/debug/ldap/rooms", fn() => DomainController::first()->getRooms());

    Route::get(
        "/debug/ldap",
        fn() => json_decode(json_encode(DomainController::first()->query()->get(), JSON_INVALID_UTF8_SUBSTITUTE), true)
    );
}
