<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    /** Managers of a room can see it, and admins can see every room. */
    public function view(User $user, Room $room): bool
    {
        return $user->hasRole('admin') || $this->manages($user, $room);
    }

    /**
     * Send Foghorn alerts to the room. Needs "access alerts", and either
     * managing the room or "alerts:all rooms". Inactive rooms take no alerts.
     */
    public function control(User $user, Room $room): bool
    {
        return $room->room_active
            && $user->can('access alerts')
            && ($user->can('alerts:all rooms') || $this->manages($user, $room));
    }

    /** Lock the room's screens: anyone who may alert it, with "alerts:lock screens". */
    public function lock(User $user, Room $room): bool
    {
        return $this->control($user, $room) && $user->can('alerts:lock screens');
    }

    private function manages(User $user, Room $room): bool
    {
        return $room->managedBy()->whereKey($user->getKey())->exists();
    }
}
