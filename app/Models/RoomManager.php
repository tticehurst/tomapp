<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['room_id', 'user_id', 'created_by'])]
class RoomManager extends Model
{
    /**
     * @return BelongsTo<Room, RoomManager>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<User, RoomManager>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
