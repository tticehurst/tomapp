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
        if (Str::contains(config('app.url'), 'https')) {
            URL::forceScheme('https');
        } else {
            URL::forceScheme('http');
        }

        try {
            if (Schema::hasTable('metas') && Meta::get('setup_complete')) {
                $this->registerLdapConnections();
            }
        } catch (QueryException $e) {
            if (! str_contains($e->getMessage(), 'does not exist')) {
                throw $e; // re-throw if it's not a missing DB error
            }
        }
        View::composer('*', function ($view) {
            $view->with('theme', Setting::get('default_theme') === 'dark' ? 'tomapp-dark' : 'tomapp');
        });
    }

    protected function registerLdapConnections(): void
    {
        LdapConnectionManager::registerFromDatabase();
    }
}
