<?php

namespace App\Support;

use App\Helpers\newLdapConnection;
use App\Models\DomainController;
use LdapRecord\Connection;

class RoomAdImporter
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public static function importRoomAd(): void
    {
        $dc = DomainController::first();
        if (! $dc) {
            return;
        }

        // check if ldap connection made
        $connection = newLdapConnection::connect();

        $rooms = $dc->getRooms();
        dd($rooms);
    }
}
