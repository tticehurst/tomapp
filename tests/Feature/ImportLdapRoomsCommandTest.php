<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\Meta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportLdapRoomsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Keep the DomainController creation from your existing
        // test setup, including its LDAP connection configuration.
    }

    public function test_it_returns_only_organizational_units_with_computers(): void
    {
        $dc = DomainController::firstOrFail();

        $rooms = $dc->getRooms();

        $names = $rooms->pluck('name')->all();

        $this->assertContains('has_computers', $names);

        $this->assertContains(
            'has_computers_child_with_computers',
            $names
        );

        $this->assertNotContains('empty_no_computers', $names);
        $this->assertNotContains('rooms', $names);
    }

    public function test_it_returns_the_correct_computer_count_for_each_ou(): void
    {
        $dc = DomainController::firstOrFail();

        $rooms = $dc->getRooms()->keyBy('name');

        $this->assertSame(
            1,
            $rooms->get('has_computers')['computer_count']
        );

        $this->assertSame(
            1,
            $rooms->get('has_computers_child_with_computers')['computer_count']
        );
    }

    public function test_it_displays_an_error_and_returns_failure_when_setup_is_not_complete(): void
    {
        Meta::set('setup_complete', 0);

        $this->artisan('tomapp:import-ldap-rooms')
            ->expectsOutput('Setup is not complete. Please complete the web setup first.')
            ->assertExitCode(1);
    }

    public function test_it_displays_an_error_and_returns_failure_when_no_domain_controller_exists(): void
    {
        DomainController::query()->delete();

        $this->artisan('tomapp:import-ldap-rooms')
            ->expectsOutput('No domain controller configured.')
            ->assertExitCode(1);
    }

    public function test_it_returns_the_distinguished_name_for_each_room(): void
    {
        $dc = DomainController::firstOrFail();

        $rooms = $dc->getRooms()->keyBy('name');

        $this->assertSame(
            'ou=has_computers,ou=rooms,dc=test,dc=local',
            strtolower($rooms->get('has_computers')['dn'])
        );

        $this->assertSame(
            'ou=has_computers_child_with_computers,ou=has_computers,ou=rooms,dc=test,dc=local',
            strtolower(
                $rooms->get('has_computers_child_with_computers')['dn']
            )
        );
    }

    public function test_it_does_not_return_the_base_ou_as_a_room(): void
    {
        $dc = DomainController::firstOrFail();

        $baseOu = "ou=rooms,{$dc->domain_name}";

        $rooms = $dc->getRooms();

        $this->assertFalse(
            $rooms->contains(
                fn (array $room): bool => strtolower($room['dn']) === strtolower($baseOu)
            )
        );
    }
}
