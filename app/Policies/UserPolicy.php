<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $actor, User $target): bool
    {
        // Users can edit their own profile; only admins can edit someone else's.
        return $actor->is($target) || $actor->hasRole("admin");
    }
}
