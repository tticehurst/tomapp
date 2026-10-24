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
     *     skipped?: int
     * }
     */
    public function import(): array
    {
        $setupComplete = Meta::get('setup_complete', false);

        if (! $setupComplete) {
            return [
                'success' => false,
                'message' => 'Setup is not complete. Please complete the web setup first.',
            ];
        }

        $dc = DomainController::first();

        if (! $dc) {
            return [
                'success' => false,
                'message' => 'No domain controller configured.',
            ];
        }

        $rooms = $dc->getRooms();

        if ($rooms->isEmpty()) {
            return [
                'success' => true,
                'message' => 'No rooms found in LDAP.',
                'imported' => 0,
            ];
        }

        $imported = 0;
        $skipped = 0;
        $importedString = '';

        foreach ($rooms as $room) {
            if (Room::where('room_name', $room['name'])->exists()) {
                $skipped++;

                continue;
            }

            Room::updateOrCreate(
                ['room_name' => $room['name']],
                [
                    'room_description' => $room['description'] ?? null,
                    'room_dn' => $room['dn'],
                    'room_active' => true,
                ]
            );
            $importedString .= $room['name']."\n";
            $imported++;
        }

        return [
            'success' => true,
            'message' => 'LDAP rooms imported successfully.',
            'imported' => $imported,
            'imported_string' => $importedString,
            'skipped' => $skipped,
        ];
    }
}
