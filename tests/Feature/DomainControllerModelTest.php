<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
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
}
