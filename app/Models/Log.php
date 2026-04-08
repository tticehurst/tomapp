<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['log_content', 'actor_id', 'room_id', 'target_user_id', 'ticket_id'])]
class Log extends Model
{
    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    // public function ticket()
    // {
    //     return $this->belongsTo(Ticket::class);
    // }
}
