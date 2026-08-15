<?php

namespace App\Support;

use App\Models\DomainController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use LdapRecord\Connection;
use LdapRecord\Container;

class LdapConnectionManager
{
    /**
     * How long a successful/failed connectivity check should be trusted for,
     * before we bother opening a fresh socket to the DC again.
     */
    protected const int STATUS_CACHE_SECONDS = 300;

    protected const string STATUS_CACHE_KEY = 'ldap_connection_status';

    public static function registerFromDatabase(): void
    {
        $dc = DomainController::first();

        if (! $dc) {
            return;
        }

        $connection = new Connection([
            'hosts' => [$dc->ip_address],
            'port' => $dc->port,
            'base_dn' => $dc->domain_name,
            'username' => $dc->username,
            'password' => $dc->password,
            'use_starttls' => $dc->use_starttls, // starttls
            'use_tls' => $dc->use_tls, // ldaps
            'options' => $dc->skip_certificate_verification ? [
                LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER,
            ] : [],
        ]);

        Container::addConnection($connection, $dc->domain_name);
        Container::setDefaultConnection($dc->domain_name);
    }

    public static function registerAndConnectFromDatabase(): void
    {
        static::registerFromDatabase();

        $dc = DomainController::first();

        if (! $dc) {
            return;
        }

        try {
            Container::getDefaultConnection()->connect();
            Session::forget('ldap_connection_error');
        } catch (\Exception $e) {
            Session::put('ldap_connection_error', 'Could not connect to LDAP Server '.$dc->ip_address.'!');
            throw $e;
        }
    }

    /**
     * @return array{connected: bool, error: string|null, checked_at: string}
     */
    public static function getCachedStatus(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(static::STATUS_CACHE_KEY);
        }

        return Cache::remember(
            static::STATUS_CACHE_KEY,
            static::STATUS_CACHE_SECONDS,
            fn () => static::checkConnection()
        );
    }

    /**
     * Perform a real connectivity check right now and return the result.
     *
     * @return array{connected: bool, error: string|null, checked_at: string}
     */
    public static function checkConnection(): array
    {
        $dc = DomainController::first();

        if (! $dc) {
            $result = [
                'connected' => false,
                'error' => 'No domain controller configured.',
                'checked_at' => now()->toIso8601String(),
            ];
            Cache::put(static::STATUS_CACHE_KEY, $result, static::STATUS_CACHE_SECONDS);

            return $result;
        }

        static::registerFromDatabase();

        try {
            Container::getDefaultConnection()->connect();

            $result = [
                'connected' => true,
                'error' => null,
                'checked_at' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            $result = [
                'connected' => false,
                'error' => 'Could not connect to LDAP Server '.$dc->ip_address.'!',
                'checked_at' => now()->toIso8601String(),
            ];
        }

        Cache::put(static::STATUS_CACHE_KEY, $result, static::STATUS_CACHE_SECONDS);

        return $result;
    }
}
