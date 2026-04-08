<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['room_name', 'room_description'])]
class Room extends Model
{
    protected function casts(): array
    {
        return [
            'room_active' => 'boolean',
        ];
    }

    public function roomManager()
    {
        return $this->hasMany(RoomManager::class, 'room_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
