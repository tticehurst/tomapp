<?php

namespace App\Reports\ReportDocuments;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportDocument;

class MyRoomsReport implements Report
{
    public function build(User $user): ReportDocument
    {
        // This report is scoped to the current user's manager assignments, not every room in the directory.
        $rooms = $user->managedRooms()->get();

        $rows = $rooms
            ->map(fn($room) => [$room->room_name, $room->room_description, $room->room_active ? "Yes" : "No"])
            ->all();

        return ReportDocument::make("My Rooms Report")
            ->keyValue("User", [
                "Name" => $user->name,
                "Email" => $user->email
            ])
            ->table(
                "Rooms ({$rooms->count()})",
                [["Name", 30], ["Description", 50], ["Endpoints", 20], ["Room active", 5]],
                $rows,
                "No rooms assigned."
            );
    }
}
