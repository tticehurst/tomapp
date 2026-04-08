<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['room_name', 'room_description', 'room_active'])]
class Room extends Model
{
    public function roomManager()
    {
        return $this->hasMany(RoomManager::class);
    }
}
