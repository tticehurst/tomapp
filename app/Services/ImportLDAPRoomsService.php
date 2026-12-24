<?php

namespace App\Services;

use App\Models\DomainController;
use App\Models\Meta;
use App\Models\Room;

class ImportLDAPRoomsService
{
    /**
     * @return array{
     *     success: bool,
     *     message: string,
     *     imported?: int,
     *     imported_string?: string,
     *     updated?: int,
     *     skipped?: int
     * }
     */
    public function import(): array
    {
        $setupComplete = Meta::get("setup_complete", false);

        if (!$setupComplete) {
            return [
                "success" => false,
                "message" => "Setup is not complete. Please complete the web setup first."
            ];
        }

        $dc = $this->getDomainController();

        if (!$dc) {
            return [
                "success" => false,
                "message" => "No domain controller configured."
            ];
        }

        $rooms = $dc->getRooms();

        if ($rooms->isEmpty()) {
            return [
                "success" => true,
                "message" => "No rooms found in LDAP.",
                "imported" => 0
            ];
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $importedString = "";
        $seenIdentifiers = [];

        foreach ($rooms as $data) {
            if (empty($data["guid"])) {
                $skipped++;

                continue;
            }
            $seenIdentifiers[] = $data["guid"];

            // Try the LDAP identifier first, then DN or name to link existing rooms.
            $room =
                Room::where("ldap_identifier", $data["guid"])->first() ??
                (Room::where("room_dn", $data["dn"])->first() ?? Room::where("room_name", $data["name"])->first());

            if (!$room) {
                Room::create([
                    "ldap_identifier" => $data["guid"],
                    "room_name" => $data["name"],
                    "room_description" => $data["description"] ?? null,
                    "room_dn" => $data["dn"],
                    "room_active" => true
                ]);

                $importedString .= $data["name"] . "\n";
                $imported++;

                continue;
            }
            $room->fill([
                "ldap_identifier" => $data["guid"],
                "room_name" => $data["name"],
                "room_dn" => $data["dn"]
            ]);

            if ($room->isDirty()) {
                $room->save();
                $updated++;
            } else {
                $skipped++;
            }
        }
        // Keep manually managed rooms active; only deactivate rooms previously linked to LDAP.
        Room::whereNotNull("ldap_identifier")
            ->whereNotIn("ldap_identifier", $seenIdentifiers)
            ->update(["room_active" => false]);

        return [
            "success" => true,
            "message" => "LDAP rooms imported successfully.",
            "imported" => $imported,
            "imported_string" => $importedString,
            "updated" => $updated,
            "skipped" => $skipped
        ];
    }

    protected function getDomainController(): ?DomainController
    {
        return DomainController::first();
    }
}
