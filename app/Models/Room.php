<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['room_name', 'room_description', 'room_dn', 'room_active', 'ldap_identifier'])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'room_active' => 'boolean',
            'room_dn' => 'string',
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
        return $this->belongsToMany(User::class, 'room_managers', 'room_id', 'user_id')
            ->withPivot('created_by')
            ->withTimestamps();
    }

    public function endpoints(): void {}
}
