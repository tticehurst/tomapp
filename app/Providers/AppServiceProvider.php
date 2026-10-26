<?php

namespace App\Providers;

use App\Models\Meta;
use App\Models\Setting;
use App\Support\LdapConnectionManager;
use Illuminate\Database\QueryException;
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
        if (! defined('K_PATH_FONTS')) {
            define('K_PATH_FONTS', resource_path('pdf-fonts'));
        }
        if (Str::contains(config('app.url'), 'https')) {
            URL::forceScheme('https');
        } else {
            URL::forceScheme('http');
        }

        $ldapConnectionError = null;

        try {
            if (Schema::hasTable('metas') && Meta::get('setup_complete')) {
                $this->registerLdapConnections();
                $ldapConnectionError = LdapConnectionManager::getCachedStatus()['error'] ?? null;
            }
        } catch (QueryException $e) {
            if (! str_contains($e->getMessage(), 'does not exist')) {
                throw $e; // re-throw if it's not a missing DB error
            }
        }
        View::composer('*', function ($view) use ($ldapConnectionError) {
            $view->with('theme', Setting::get('default_theme') === 'dark' ? 'dark' : 'light');
            $view->with('ldapConnectionError', $ldapConnectionError);
        });
    }

    protected function registerLdapConnections(): void
    {
        LdapConnectionManager::registerFromDatabase();
    }
}
