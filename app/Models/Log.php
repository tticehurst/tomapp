<?php

namespace App\Models;

use Database\Factories\LogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['log_content', 'action', 'actor_id', 'target_room_id', 'target_user_id', 'target_ticket_id', 'ldap'])]
class Log extends Model
{
    /** @use HasFactory<LogFactory> */
    use HasFactory;

    protected $casts = [
        'ldap' => 'boolean',
    ];

    /**
     * @return BelongsTo<User, Log>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<Room, Log>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'target_room_id');
    }

    /**
     * @return BelongsTo<User, Log>
     */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    // public function ticket()
    // {
    //     return $this->belongsTo(Ticket::class, 'target_ticket_id');
    // }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Log $log) {
            if (request()->hasHeader('X-Forwarded-For')) {
                $log->ip_address = request()->header('X-Forwarded-For');
            } else {
                $log->ip_address = request()->ip();
            }
        });
    }
}
