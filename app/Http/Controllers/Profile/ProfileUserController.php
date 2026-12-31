<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\DomainController;
use App\Models\Room;
use App\Models\User;
use App\Services\LoggerService as Logger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\RedirectResponse;

class ProfileUserController extends Controller
{
    public function index(?int $userId = null): View
    {
        $user =
            isset($userId) && Auth::user()->hasPermissionTo("settings:users")
                ? User::findOrFail($userId)
                : Auth::user();

        $domain = DomainController::first()->dnsDomain;
        $rooms = Room::all();

        $roles = Role::all()->select("name", "id")->toArray();

        return view("profile.profile", compact("user", "domain", "roles", "rooms"));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        // Only the profile owner (or an admin) may change this profile.
        Gate::authorize("update", $user);

        $isSelf = $request->user()->is($user);

        // Decide what is editable from the stored model, never from request input.
        if ($user->ldap) {
            $validated = $request->validate([
                "profile_icon" => ["required", "url:http,https"]
            ]);
        } else {
            $rules = [
                "email" => ["required", "email", "max:255", "unique:users,email,{$user->id}"],
                "profile_icon" => ["nullable", "url:http,https"],
                "name" => ["required", "string", "max:255"]
            ];

            // Passwords can only be changed by the account owner.
            if ($isSelf) {
                $rules["password"] = ["nullable", Password::min(8)];
            }

            $validated = $request->validate($rules);

            // The "hashed" cast on User hashes this; blank means "leave unchanged".
            if (blank($validated["password"] ?? null)) {
                unset($validated["password"]);
            }

            if (blank($validated["profile_icon"] ?? null)) {
                $validated["profile_icon"] = "https://avatars.laravel.cloud/{$user->email}";
            }
        }

        $user->update($validated);

        Logger::updatedProfile(Auth::user(), $user);

        return redirect()->back()->with("success", "Profile updated successfully!");
    }
}
