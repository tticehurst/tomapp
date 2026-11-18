<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Support\LdapConnectionManager;
use Illuminate\Support\Facades\Cache;
use ReflectionMethod;
use Tests\TestCase;

class LdapConnectionManagerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_register_from_database_does_nothing_if_no_dc_in_db(): void
    {
        DomainController::query()->delete();

        $this->assertDatabaseCount('domain_controllers', 0);

        LdapConnectionManager::registerFromDatabase();

        $this->assertDatabaseCount('domain_controllers', 0);
    }

    public function test_register_and_connect_does_nothing_if_no_dc_in_db(): void
    {
        DomainController::query()->delete();

        $this->assertDatabaseCount('domain_controllers', 0);

        LdapConnectionManager::registerAndConnectFromDatabase();

        $this->assertDatabaseCount('domain_controllers', 0);
    }

    public function test_exception_raised_if_no_dc_exists_when_register_and_connect_called(): void
    {
        DomainController::first()->update(['ip_address' => '1.1.1.1']);
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageIsOrContains('Can\'t contact LDAP server');

        LdapConnectionManager::registerAndConnectFromDatabase();
    }

    public function test_get_cached_status_forgets_cache_when_force_refresh_true(): void
    {
        $dc = DomainController::first() ?? DomainController::factory()->create();

        $method = new ReflectionMethod(LdapConnectionManager::class, 'statusCacheKey');
        $key = $method->invoke(null, $dc);

        $sentinel = ['sentinel' => true];
        Cache::put($key, $sentinel, 60);

        $this->assertSame($sentinel, LdapConnectionManager::getCachedStatus());

        $result = LdapConnectionManager::getCachedStatus(true);

        $this->assertArrayNotHasKey('sentinel', $result);
        $this->assertNotSame($sentinel, Cache::get($key));
    }
}
