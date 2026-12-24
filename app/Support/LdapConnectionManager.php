<?php

namespace App\Support;

use App\Models\DomainController;
use App\Services\NewLdapConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use LdapRecord\Auth\BindException;
use LdapRecord\Container;

class LdapConnectionManager
{
    /**
     * How long a successful/failed connectivity check should be trusted for,
     * before we bother opening a fresh socket to the DC again.
     */
    protected const int STATUS_CACHE_SECONDS = 300;

    public static function clearCachedStatus(): void
    {
        Cache::forget("ldap_connection_status");

        if ($dc = DomainController::first()) {
            Cache::forget(static::statusCacheKey($dc));
        }
    }

    protected static function statusCacheKey(?DomainController $dc): string
    {
        // Scope cached status to the current connection settings so edits trigger a fresh check.
        return $dc
            ? "ldap_connection_status_" .
                    hash(
                        "sha256",
                        serialize([
                            $dc->updated_at?->format("c"),
                            $dc->ip_address,
                            $dc->port,
                            $dc->domain_name,
                            $dc->username,
                            $dc->password,
                            $dc->use_tls,
                            $dc->use_starttls,
                            $dc->skip_certificate_verification
                        ])
                    )
            : "ldap_connection_status";
    }

    public static function registerFromDatabase(): void
    {
        $dc = DomainController::first();

        if (!$dc) {
            return;
        }
        $connection = NewLdapConnection::connect();

        Container::addConnection($connection, $dc->domain_name);
        Container::setDefaultConnection($dc->domain_name);
    }

    public static function registerAndConnectFromDatabase(): void
    {
        static::registerFromDatabase();

        $dc = DomainController::first();

        if (!$dc) {
            return;
        }

        try {
            Container::getDefaultConnection()->connect();
            Session::forget("ldap_connection_error");
        } catch (\Exception $e) {
            Session::put("ldap_connection_error", "Could not connect to LDAP Server {$dc->ip_address}!");
            throw $e;
        }
    }

    /**
     * @return array{connected: bool, error: string|null, checked_at: string}
     */
    public static function getCachedStatus(bool $forceRefresh = false): array
    {
        $dc = DomainController::first();
        $cacheKey = static::statusCacheKey($dc);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, static::STATUS_CACHE_SECONDS, fn() => static::checkConnection());
    }

    /**
     * Perform a real connectivity check right now and return the result.
     *
     * @return array{connected: bool, error: string|null, checked_at: string}
     */
    public static function checkConnection(): array
    {
        try {
            $dc = DomainController::first();

            if (!$dc) {
                $result = [
                    "connected" => false,
                    "error" => "No domain controller configured.",
                    "checked_at" => now()->toIso8601String()
                ];
                Cache::put(static::statusCacheKey($dc), $result, static::STATUS_CACHE_SECONDS);

                return $result;
            }

            static::registerFromDatabase();

            Container::getDefaultConnection()->connect();

            $result = [
                "connected" => true,
                "error" => null,
                "checked_at" => now()->toIso8601String()
            ];

            Cache::put(static::statusCacheKey($dc), $result, static::STATUS_CACHE_SECONDS);

            return $result;
        } catch (BindException $e) {
            $result = [
                "connected" => false,
                "error" => "Could not connect to LDAP Server {$dc->ip_address}: {$e->getMessage()}.",
                "checked_at" => now()->toIso8601String()
            ];
            Cache::put(static::statusCacheKey($dc), $result, static::STATUS_CACHE_SECONDS);

            return $result;
        }
    }
}
