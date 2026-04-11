<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * @property-read AccessLevel|null $accessLevel
 */
#[Fillable(['name', 'email', 'password', 'profile_icon', 'updated_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    public function accessLevel()
    {
        return $this->hasOne(AccessLevel::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function updatedUsers()
    {
        return $this->hasMany(User::class, 'updated_by');
    }

    public function managedRooms()
    {
        return $this->belongsToMany(Room::class, 'room_managers', 'user_id', 'room_id');
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! $user->profile_icon) {
                $uuid = $user->email ?? Str::uuid();
                $user->profile_icon = "https://avatars.laravel.cloud/{$uuid}";
            }

        });

        static::created(function (User $user) {
            $user->accessLevel()->create();
            $user->accessLevel->access_admin = Meta::get('setup_complete') ? true : false;
            $user->accessLevel->save();
        });

        static::updating(function (User $user) {
            $user->updated_by = Auth::user()?->id;
        });

    }
}
