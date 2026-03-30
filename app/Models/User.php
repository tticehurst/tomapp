<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'profile_icon'])]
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

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (! $user->profile_icon) {
                $uuid = Str::uuid();
                $user->profile_icon = "https://avatars.laravel.cloud/{$uuid}";
            }
        });

        static::created(function (User $user) {
            $user->accessLevel()->create();
        });
    }
}
