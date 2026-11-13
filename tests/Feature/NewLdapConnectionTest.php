<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Services\NewLdapConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LdapRecord\Connection;
use LdapRecord\Query\Builder;
use Tests\TestCase;

class NewLdapConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_exception_raised_when_no_dc_in_database(): void
    {
        DomainController::query()->delete();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageIsOrContains('No Domain Controller found in the database.');

        NewLdapConnection::connect();
    }

    public function test_detect_directory_type_identifies_active_directory(): void
    {
        $connection = \Mockery::mock(Connection::class);
        $query = \Mockery::mock(Builder::class);

        $connection->shouldReceive('query')->once()->andReturn($query);
        $query->shouldReceive('setDn')->once()->with('')->andReturnSelf();
        $query->shouldReceive('read')->once()->andReturnSelf();
        $query->shouldReceive('whereHas')->once()->with('objectclass')->andReturnSelf();

        $rootDseEntry = [
            'forestfunctionality' => ['7'],
        ];

        $query->shouldReceive('first')->once()->andReturn($rootDseEntry);

        $directoryType = NewLdapConnection::detectDirectoryType($connection);

        $this->assertEquals('activedirectory', $directoryType);
    }

    public function test_get_user_identifiers_for_active_directory(): void
    {
        $connection = \Mockery::mock(Connection::class);
        $query = \Mockery::mock(Builder::class);

        $connection->shouldReceive('query')->once()->andReturn($query);
        $query->shouldReceive('where')->once()->with('objectClass', 'user')->andReturnSelf();
        $query->shouldReceive('recursive')->once()->andReturnSelf();
        $query->shouldReceive('where')->once()->with('objectCategory', 'person')->andReturnSelf();
        $query->shouldReceive('get')->once()->with(['objectguid', 'entryuuid', 'mail'])->andReturn([
            [
                'objectguid' => [hex2bin('33221100554477668899aabbccddeeff')],
                'mail' => ['user@example.test'],
            ],
            [
                'objectguid' => [hex2bin('33221100554477668899aabbccddeeff')],
                'mail' => [''],
            ],
        ]);

        $directory = NewLdapConnection::getUserIdentifiers($connection, 'activedirectory');

        $this->assertCount(1, $directory['identifiers']);
        $this->assertCount(1, $directory['emails']);
    }
}
