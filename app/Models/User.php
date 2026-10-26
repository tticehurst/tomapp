<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'profile_icon', 'updated_by', 'ldap'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'logged_in_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public function allPermissions(): array
    {
        return $this->getAllPermissions()->pluck('name')->toArray();
    }

    /**
     * @return list<string>
     */
    public function allRoles(): array
    {
        return $this->getRoleNames()->toArray();
    }

    /**
     * @return BelongsTo<User, User>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<User, User>
     */
    public function updatedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'updated_by');
    }

    /**
     * @return BelongsToMany<Room, User>
     */
    public function managedRooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'room_managers', 'user_id', 'room_id')->withPivot('created_by');
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! $user->profile_icon) {
                $uuid = $user->email ?? Str::uuid();
                $user->profile_icon = "https://avatars.laravel.cloud/{$uuid}";
            }

        });

        static::updating(function (User $user) {
            $user->updated_by = Auth::user()?->id;
        });

    }
}
