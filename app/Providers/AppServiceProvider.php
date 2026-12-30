<?php

namespace App\Providers;

use App\Models\Meta;
use App\Models\Setting;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Support\LdapConnectionManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

use function defined;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (!defined("K_PATH_FONTS")) {
            define("K_PATH_FONTS", resource_path("pdf-fonts"));
        }
        if (Str::contains(config("app.url"), "https")) {
            URL::forceScheme("https");
        } else {
            URL::forceScheme("http");
        }

        // Registered explicitly so a missing/misnamed policy fails loudly instead of silently denying (403).
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for(
            "login",
            fn(Request $request) => Limit::perMinute(5)->by(
                $request->ip() . "|" . Str::lower((string) ($request->input("username") ?? $request->input("email")))
            )
        );

        try {
            if (Schema::hasTable("metas") && Meta::get("setup_complete")) {
                $this->registerLdapConnections();
            }
        } catch (QueryException $e) {
            if (!str_contains($e->getMessage(), "does not exist")) {
                throw $e; // re-throw if it's not a missing DB error
            }
        }

        // Resolved once per request and stored on the request object. Capturing
        // these in the closure would freeze them for the life of an Octane worker.
        View::composer("*", function ($view): void {
            $request = request();

            if (!$request->attributes->has("layout_data")) {
                $request->attributes->set("layout_data", [
                    "theme" => Setting::get("default_theme") === "dark" ? "dark" : "light",
                    "ldapConnectionError" => $this->currentLdapError()
                ]);
            }

            $view->with($request->attributes->get("layout_data"));
        });
    }

    protected function currentLdapError(): ?string
    {
        try {
            if (Meta::get("setup_complete")) {
                return LdapConnectionManager::getCachedStatus()["error"] ?? null;
            }
        } catch (QueryException) {
            // Database not ready yet (e.g. before first migration).
        }

        return null;
    }

    protected function registerLdapConnections(): void
    {
        LdapConnectionManager::registerFromDatabase();
    }
}
