<?php

namespace App\Http\Controllers;

use App\Models\DomainController;
use Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SettingControllerUser extends Controller
{
    public function index(Request $request): View
    {
        $users = $request->query("q")
            ? User::where("name", "LIKE", "%{$request->query("q")}%")
                ->orWhere("email", "LIKE", "%{$request->query("q")}%")
                ->paginate(5)
                ->withQueryString()
            : User::paginate(5);
        $domain = DomainController::first()->dnsDomain;
        $permissions = Permission::all()->pluck("name")->toArray();

        return view("settings.users", compact("users", "domain", "permissions"));
    }

    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasRole("admin"), 403);

        $validated = $request->validate([
            "roles" => ["array"],
            "roles.*" => ["integer", "exists:roles,id"]
        ]);

        $roleIds = array_map("intval", $validated["roles"] ?? []);

        if ((int) $user->id === 1) {
            $adminRoleId = Role::where("name", "admin")->value("id");

            if ($adminRoleId) {
                $roleIds[] = (int) $adminRoleId;
            }
        }

        $user->syncRoles(array_unique($roleIds));

        return redirect()
            ->back()
            ->with(
                "success",
                "User roles updated successfully. (" . implode(", ", $user->getRoleNames()->toArray()) . ")"
            );
    }

    public function updateRooms(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            "rooms" => ["array"],
            "rooms.*" => ["integer", "exists:rooms,id"]
        ]);

        if (empty($validated["rooms"])) {
            return redirect()
                ->back()
                ->withErrors(["error" => "At least one room must be selected."]);
        }

        $roomIds = array_map("intval", $validated["rooms"] ?? []);

        $current = $user->managedRooms()->pluck("rooms.id")->all();

        $user->managedRooms()->detach(array_diff($current, $roomIds));

        $user
            ->managedRooms()
            ->attach(
                collect(array_diff($roomIds, $current))
                    ->mapWithKeys(fn(int $id) => [$id => ["created_by" => auth()->id()]])
                    ->all()
            );

        return redirect()->back()->with("success", "User rooms updated successfully.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ((int) $user->id === (int) Auth::id()) {
            return back()->withErrors(["error" => "You cannot delete your own account."]);
        } else {
            $user->delete();

            return redirect()
                ->route("settings.users")
                ->with("success", "User deleted successfully. ({$user->name})");
        }
    }
}
