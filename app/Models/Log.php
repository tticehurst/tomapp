<?php

namespace App\Models;

use Database\Factories\LogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $log_content
 * @property int|null $actor_id
 * @property int|null $target_room_id
 * @property int|null $target_user_id
 * @property string $action
 * @property bool $ldap
 * @property string|null $ip_address
 * @property-read User|null $actor
 * @property-read Room|null $room
 * @property-read User|null $targetUser
 * @method static \Database\Factories\LogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereAction($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereActorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereIpAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereLdap($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereLogContent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereTargetRoomId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereTargetUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereUpdatedAt($value)
 * @mixin \Eloquent
 */
#[Fillable(["log_content", "action", "actor_id", "target_room_id", "target_user_id", "target_ticket_id", "ldap"])]
class Log extends Model
{
    /** @use HasFactory<LogFactory> */
    use HasFactory;

    protected $casts = [
        "ldap" => "boolean"
    ];

    /**
     * @return BelongsTo<User, Log>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, "actor_id");
    }

    /**
     * @return BelongsTo<Room, Log>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, "target_room_id");
    }

    /**
     * @return BelongsTo<User, Log>
     */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, "target_user_id");
    }

    // public function ticket()
    // {
    //     return $this->belongsTo(Ticket::class, 'target_ticket_id');
    // }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Log $log) {
            // Capture the request address alongside the event so later log views need no request context.
            $log->ip_address = request()->ip();
        });
    }
}
