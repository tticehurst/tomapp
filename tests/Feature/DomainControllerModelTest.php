<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use LdapRecord\Connection;
use LdapRecord\Container;
use LdapRecord\Query\Builder;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class DomainControllerModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_casts_return_expected_data_types(): void
    {
        $dc = DomainController::factory()->create(['password' => 'abcd']);

        $this->assertIsBool($dc->use_starttls);
        $this->assertIsBool($dc->use_tls);

        $this->assertSame('abcd', $dc->password);
    }

    public function test_updated_by_relation_is_a_user(): void
    {
        $user = User::factory()->create();
        $dc = DomainController::first();

        $dc->updated_by = $user->id;
        $dc->save();

        $this->assertNotNull($dc->updatedBy);
        $this->assertEquals($user->id, $dc->updatedBy()->first()->id);
    }

    public function test_expected_rooms_returned_from_get_rooms(): void
    {
        $dc = DomainController::first();
        $rooms = $dc->getRooms();

        $this->assertInstanceOf(Collection::class, $rooms);
        $this->assertCount(2, $rooms);

        $dns = $rooms->pluck('dn');

        $this->assertContains('ou=has_computers,ou=rooms,dc=test,dc=local', $dns);
        $this->assertContains('ou=has_computers_child_with_computers,ou=has_computers,ou=rooms,dc=test,dc=local', $dns);
        $this->assertNotContains('ou=empty_no_computers,ou=rooms,dc=test,dc=local', $dns);

        $rooms->each(function ($room) {
            $this->assertArrayHasKey('dn', $room);
            $this->assertArrayHasKey('objectClass', $room);
            $this->assertArrayHasKey('name', $room);
            $this->assertArrayHasKey('computer_count', $room);
            $this->assertNotEmpty($room['objectClass']);
            $this->assertNotEmpty($room['name']);
            $this->assertGreaterThanOrEqual(1, $room['computer_count']);
        });
    }

    public function test_get_rooms_queries_for_computer_objects_on_active_directory(): void
    {
        $dc = DomainController::first();
        $dc->directory_type = 'activedirectory';

        $baseOu = "OU=rooms,{$dc->domain_name}";
        $objectClassFilters = [];

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('in')->with($baseOu)->andReturnSelf();
        $builder->shouldReceive('recursive')->andReturnSelf();
        $builder->shouldReceive('where')
            ->andReturnUsing(function (string $field, string $value) use (&$objectClassFilters, $builder) {
                $objectClassFilters[] = [$field, $value];

                return $builder;
            });

        // 1st get() = computers, 2nd get() = organizational units
        $builder->shouldReceive('get')->andReturn(
            [['dn' => "cn=pc1,ou=lab1,{$baseOu}", 'cn' => ['pc1']]],
            [['dn' => "ou=lab1,{$baseOu}", 'ou' => ['lab1'], 'objectclass' => ['organizationalUnit']]],
        );

        /** @var MockInterface&Connection $connection */
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('setDispatcher');
        $connection->shouldReceive('query')->andReturn($builder);

        Container::addConnection($connection, $dc->domain_name);

        $rooms = $dc->getRooms();

        $this->assertContains(['objectClass', 'computer'], $objectClassFilters);
        $this->assertNotContains(['objectClass', 'device'], $objectClassFilters);

        $this->assertCount(1, $rooms);
        $this->assertSame('lab1', $rooms->first()['name']);
        $this->assertSame(1, $rooms->first()['computer_count']);
    }

    public function test_normalise_guid_returns_expected_value_through_get_rooms_method(): void
    {
        $dc = DomainController::first();

        $baseOu = "OU=rooms,{$dc->domain_name}";

        $binaryGuid = hex2bin('00112233445566778899aabbccddeeff');
        $this->assertSame(16, \strlen($binaryGuid));

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('in')->with($baseOu)->andReturnSelf();
        $builder->shouldReceive('recursive')->andReturnSelf();
        $builder->shouldReceive('where')->andReturnSelf();

        $builder->shouldReceive('get')->andReturn(
            [
                ['dn' => "cn=pc1,ou=binary,$baseOu", 'cn' => ['pc1']],
                ['dn' => "cn=pc2,ou=uppercase,$baseOu", 'cn' => ['pc2']],
                ['dn' => "cn=pc3,ou=missing,$baseOu", 'cn' => ['pc3']],
                ['dn' => "cn=pc4,ou=emptystring,$baseOu", 'cn' => ['pc4']],
            ],
            [
                [
                    'dn' => "ou=binary,$baseOu",
                    'ou' => ['binary'],
                    'objectclass' => ['organizationalUnit'],
                    'objectguid' => [$binaryGuid],
                ],
                [
                    'dn' => "ou=uppercase,$baseOu",
                    'ou' => ['uppercase'],
                    'objectclass' => ['organizationalUnit'],
                    'entryuuid' => ['ABCDEF01-2345-6789-ABCD-EF0123456789'],
                ],
                [
                    'dn' => "ou=missing,$baseOu",
                    'ou' => ['missing'],
                    'objectclass' => ['organizationalUnit'],
                ],
                [
                    'dn' => "ou=emptystring,$baseOu",
                    'ou' => ['emptystring'],
                    'objectclass' => ['organizationalUnit'],
                    'objectguid' => [''],
                ],
            ],
        );

        /** @var MockInterface&Connection $connection */
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('setDispatcher');
        $connection->shouldReceive('query')->andReturn($builder);

        Container::addConnection($connection, $dc->domain_name);

        $rooms = $dc->getRooms()->keyBy('name');

        $this->assertCount(4, $rooms);

        $this->assertSame('33221100-5544-7766-8899-aabbccddeeff', $rooms['binary']['guid']);
        $this->assertSame('abcdef01-2345-6789-abcd-ef0123456789', $rooms['uppercase']['guid']);
        $this->assertSame('', $rooms['missing']['guid']);
        $this->assertSame('', $rooms['emptystring']['guid']);
    }

    public function test_expected_computers_are_returned_from_ou(): void
    {

        $dc = DomainController::first();
        $ou = "OU=has_computers,OU=rooms,{$dc->domain_name}";

        $computers = $dc->getComputerNamesInOU($ou);
        $this->assertEqualsCanonicalizing([
            'pc under has_computers room directly',
            'pc under has_computers room indirectly',
        ], $computers->all());
    }

    public function test_get_computer_names_in_ou_queries_for_computer_objects_on_active_directory(): void
    {
        $dc = DomainController::first();
        $dc->directory_type = 'activedirectory';

        $ou = "OU=rooms,{$dc->domain_name}";
        $objectClassFilters = [];

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('in')->with($ou)->andReturnSelf();
        $builder->shouldReceive('recursive')->andReturnSelf();
        $builder->shouldReceive('where')
            ->andReturnUsing(function (string $field, string $value) use (&$objectClassFilters, $builder) {
                $objectClassFilters[] = [$field, $value];

                return $builder;
            });

        $builder->shouldReceive('get')->andReturn([
            ['dn' => "cn=pc1,{$ou}", 'cn' => ['pc1']],
            ['dn' => "cn=pc2,{$ou}", 'cn' => ['pc2']],
            ['dn' => "cn=nameless,{$ou}"], // no cn, should be filtered out
        ]);

        /** @var MockInterface&Connection $connection */
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('setDispatcher');
        $connection->shouldReceive('query')->andReturn($builder);

        Container::addConnection($connection, $dc->domain_name);

        $names = $dc->getComputerNamesInOU($ou);

        $this->assertContains(['objectClass', 'computer'], $objectClassFilters);
        $this->assertNotContains(['objectClass', 'device'], $objectClassFilters);
        $this->assertSame(['pc1', 'pc2'], $names->all());
    }
}
