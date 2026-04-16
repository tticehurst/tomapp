<?php

namespace App\Providers;

use App\Models\DomainController;
use App\Models\Meta;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use LdapRecord\Connection;
use LdapRecord\Container;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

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

    }

    protected function registerLdapConnections(): void
    {
        DomainController::all()->each(function (DomainController $dc, int $index) {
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

            Container::addConnection($connection, $dc->domain_name);

            if ($index === 0) {
                Container::setDefaultConnection($dc->domain_name);
            }
        });
    }
}
