<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\Meta;
use App\Models\Room;
use App\Services\ImportLDAPRoomsService;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class ImportLdapRoomsServiceTest extends TestCase
{
    /**
     * @param  array<int, array{guid: string, name: string, dn: string, description?: string}>  $rooms
     */
    private function fakeDcWithRooms(array $rooms): DomainController
    {
        /** @var DomainController&MockInterface $dc */
        $dc = Mockery::mock(DomainController::class);
        $dc->shouldReceive("getRooms")->once()->andReturn(collect($rooms));

        return $dc;
    }

    private function makeService(?DomainController $dc): ImportLDAPRoomsService
    {
        /** @var ImportLDAPRoomsService&MockInterface $service */
        $service = Mockery::mock(ImportLDAPRoomsService::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $service->shouldReceive("getDomainController")->once()->andReturn($dc);

        return $service;
    }

    public function test_no_rooms_message_returned_if_rooms_array_is_empty(): void
    {
        Meta::set("setup_complete", true);

        $result = $this->makeService($this->fakeDcWithRooms([]))->import();

        $this->assertSame(
            [
                "success" => true,
                "message" => "No rooms found in LDAP.",
                "imported" => 0
            ],
            $result
        );
    }

    public function test_error_returned_if_no_domain_controller_configured(): void
    {
        Meta::set("setup_complete", true);

        $result = $this->makeService(null)->import();

        $this->assertFalse($result["success"]);
        $this->assertSame("No domain controller configured.", $result["message"]);
    }

    public function test_rooms_missing_from_ldap_are_deactivated_and_seen_rooms_stay_active(): void
    {
        Meta::set("setup_complete", true);

        $seen = Room::create([
            "ldap_identifier" => "guid-seen",
            "room_name" => "Room A",
            "room_dn" => "CN=Room A,OU=Rooms,DC=test,DC=internal",
            "room_active" => true
        ]);

        $gone = Room::create([
            "ldap_identifier" => "guid-gone",
            "room_name" => "Room B",
            "room_dn" => "CN=Room B,OU=Rooms,DC=test,DC=internal",
            "room_active" => true
        ]);

        $dc = $this->fakeDcWithRooms([
            ["guid" => "guid-seen", "name" => "Room A", "dn" => "CN=Room A,OU=Rooms,DC=test,DC=internal"]
        ]);

        $this->makeService($dc)->import();

        $this->assertTrue($seen->fresh()->room_active);
        $this->assertFalse($gone->fresh()->room_active);
    }

    public function test_rooms_without_an_ldap_identifier_are_not_deactivated(): void
    {
        Meta::set("setup_complete", true);

        // Manually created rooms have no LDAP identity, so LDAP omissions must not deactivate them.
        $manual = Room::create([
            "ldap_identifier" => null,
            "room_name" => "Manual Room",
            "room_dn" => "CN=Manual,OU=Rooms,DC=test,DC=internal",
            "room_active" => true
        ]);

        $dc = $this->fakeDcWithRooms([
            ["guid" => "guid-other", "name" => "Other", "dn" => "CN=Other,OU=Rooms,DC=test,DC=internal"]
        ]);

        $this->makeService($dc)->import();

        $this->assertTrue($manual->fresh()->room_active);
    }

    public function test_ldap_entries_without_a_guid_are_skipped(): void
    {
        Meta::set("setup_complete", true);

        // Without a stable GUID, this entry cannot be reconciled safely on later syncs.
        $dc = $this->fakeDcWithRooms([
            ["guid" => "", "name" => "No Guid", "dn" => "CN=NoGuid,OU=Rooms,DC=test,DC=internal"]
        ]);

        $result = $this->makeService($dc)->import();

        $this->assertSame(1, $result["skipped"]);
        $this->assertSame(0, $result["imported"]);
        $this->assertDatabaseMissing("rooms", ["room_name" => "No Guid"]); // adjust table name if needed
    }

    public function test_existing_room_is_updated_when_ldap_values_have_changed(): void
    {
        Meta::set("setup_complete", true);

        $room = Room::create([
            "ldap_identifier" => "guid-1",
            "room_name" => "Old Name",
            "room_dn" => "CN=Old Name,OU=Rooms,DC=test,DC=internal",
            "room_active" => true
        ]);

        $dc = $this->fakeDcWithRooms([
            ["guid" => "guid-1", "name" => "New Name", "dn" => "CN=New Name,OU=Rooms,DC=test,DC=internal"]
        ]);

        $result = $this->makeService($dc)->import();

        $this->assertSame(1, $result["updated"]);
        $this->assertSame(0, $result["imported"]);
        $this->assertSame(0, $result["skipped"]);

        $room->refresh();
        $this->assertSame("New Name", $room->room_name);
        $this->assertSame("CN=New Name,OU=Rooms,DC=test,DC=internal", $room->room_dn);
    }

    public function test_existing_room_matched_by_name_gets_its_ldap_identifier_set(): void
    {
        Meta::set("setup_complete", true);

        $room = Room::create([
            "ldap_identifier" => null,
            "room_name" => "Room A",
            "room_dn" => "CN=Room A,OU=Rooms,DC=test,DC=internal",
            "room_active" => true
        ]);

        $dc = $this->fakeDcWithRooms([
            ["guid" => "guid-a", "name" => "Room A", "dn" => "CN=Room A,OU=Rooms,DC=test,DC=internal"]
        ]);

        $result = $this->makeService($dc)->import();

        $this->assertSame(1, $result["updated"]);
        $this->assertSame("guid-a", $room->fresh()->ldap_identifier);
    }

    public function test_existing_room_is_skipped_when_nothing_has_changed(): void
    {
        Meta::set("setup_complete", true);

        Room::create([
            "ldap_identifier" => "guid-1",
            "room_name" => "Room A",
            "room_dn" => "CN=Room A,OU=Rooms,DC=test,DC=internal",
            "room_active" => true
        ]);

        $dc = $this->fakeDcWithRooms([
            ["guid" => "guid-1", "name" => "Room A", "dn" => "CN=Room A,OU=Rooms,DC=test,DC=internal"]
        ]);

        $result = $this->makeService($dc)->import();

        $this->assertSame(0, $result["updated"]);
        $this->assertSame(1, $result["skipped"]);
    }
}
