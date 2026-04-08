<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomManager extends Model
{
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
