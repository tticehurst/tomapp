<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $room_name
 * @property string|null $room_description
 * @property bool $room_active
 * @property string|null $room_dn
 * @property string|null $ldap_identifier
 * @property-read Collection<int, User> $managedBy
 * @property-read int|null $managed_by_count
 * @method static \Database\Factories\RoomFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereLdapIdentifier($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomDn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereUpdatedAt($value)
 * @mixin \Eloquent
 */
#[Fillable(["room_name", "room_description", "room_dn", "room_active", "ldap_identifier"])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            "room_active" => "boolean",
            "room_dn" => "string"
        ];
    }

    /**
     * @return BelongsTo<User, Room>
     */
    // public function createdBy(): BelongsTo
    // {
    //     return $this->belongsTo(User::class, 'created_by');
    // }

    /**
     * @return BelongsToMany<User, Room>
     */
    public function managedBy(): BelongsToMany
    {
        // The pivot records who made an assignment; timestamps preserve when each manager link changed.
        return $this->belongsToMany(User::class, "room_managers", "room_id", "user_id")
            ->withPivot("created_by")
            ->withTimestamps();
    }

    public function endpoints(): void {}
}
