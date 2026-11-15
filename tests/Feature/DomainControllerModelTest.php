<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use Illuminate\Support\Collection;
use LdapRecord\Connection;
use LdapRecord\Container;
use LdapRecord\Query\Builder;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DomainControllerModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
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

        // OpenLDAP: the fixtures contain `device` objects, so two OUs qualify as rooms.
        $this->assertCount(2, $dc->getRooms());

        // Active Directory: the query switches to `computer` objects. The OpenLDAP
        // fixtures contain none, so no OU qualifies. If the query still looked for
        // `device` objects this would return the same two rooms as above.
        $dc->directory_type = 'activedirectory';

        $this->assertCount(0, $dc->getRooms());
    }

    /** @return array<string, array{string|null, string}> */
    public static function normaliseGuidProvider(): array
    {
        return [
            '16 raw bytes are converted to a GUID string' => [
                hex2bin('00112233445566778899aabbccddeeff'),
                '33221100-5544-7766-8899-aabbccddeeff',
            ],
            'already-formatted values are lower-cased' => [
                'ABCDEF01-2345-6789-ABCD-EF0123456789',
                'abcdef01-2345-6789-abcd-ef0123456789',
            ],
            'null becomes an empty string' => [null, ''],
            'an empty string stays empty' => ['', ''],
        ];
    }

    #[DataProvider('normaliseGuidProvider')]
    public function test_normalise_guid_returns_expected_value(?string $value, string $expected): void
    {
        // OpenLDAP can't return a binary objectGUID, so exercise the helper directly.
        $dc = new DomainController;
        $normalise = new \ReflectionMethod($dc, 'normaliseGuid');

        $this->assertSame($expected, $normalise->invoke($dc, $value));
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
        $ou = "OU=has_computers,OU=rooms,{$dc->domain_name}";

        // OpenLDAP: looks for `device` objects, which the fixtures contain.
        $this->assertCount(2, $dc->getComputerNamesInOU($ou));

        // Active Directory: looks for `computer` objects, which the fixtures don't contain.
        $dc->directory_type = 'activedirectory';

        $this->assertCount(0, $dc->getComputerNamesInOU($ou));
    }

    public function test_get_computer_names_in_ou_skips_computers_without_a_cn(): void
    {
        // Kept as a Mockery test on purpose: an LDAP `device` entry must have a cn,
        // so the real server can never return a nameless computer to filter out.
        $dc = DomainController::first();

        $ou = "OU=rooms,{$dc->domain_name}";

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('in')->with($ou)->andReturnSelf();
        $builder->shouldReceive('recursive')->andReturnSelf();
        $builder->shouldReceive('where')->andReturnSelf();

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

        $this->assertSame(['pc1', 'pc2'], $dc->getComputerNamesInOU($ou)->all());
    }
}
