<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DomainController;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Services\Foghorn\FoghornException;
use App\Services\Foghorn\FoghornSettings;
use App\Services\RoomComputersService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\RedirectResponse;

class AdminUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $users = ($request->query('q')) ? User::where('name', 'LIKE', "%{$request->query('q')}%")
            ->orWhere('email', 'LIKE', "%{$request->query('q')}%")
            ->paginate(5)
            ->withQueryString() : User::paginate(5);

        $settings = Setting::all();
        $domain = DomainController::first()->dnsDomain;
        $permissions = Permission::all()->pluck('name')->toArray();
        $ldapSettings = DomainController::first();

        // Manage rooms: active rooms first, then by name.
        $rooms = Room::with('managedBy:id,name')
            ->orderByDesc('room_active')
            ->orderBy('room_name')
            ->get();
        $computers = app(RoomComputersService::class);
        $roomComputerCounts = $rooms->mapWithKeys(fn (Room $room): array => [$room->id => $computers->computerCount($room)]);
        $managerOptions = User::orderBy('name')->get(['id', 'name', 'email']);

        $foghorn = $this->foghornStatus(app(FoghornSettings::class));

        return view('admin.admin', compact(
            'users', 'settings', 'domain', 'permissions', 'ldapSettings',
            'rooms', 'roomComputerCounts', 'managerOptions', 'foghorn',
        ));
    }

    /**
     * What the Foghorn card shows: the saved address, and whether the token
     * works right now (checked quickly, so a Foghorn outage cannot stall the page).
     *
     * @return array{url: string|null, has_token: bool, connected: bool, name: string|null, scopes: list<string>, version: string|null, error: string|null}
     */
    private function foghornStatus(FoghornSettings $settings): array
    {
        $status = [
            'url' => $settings->url(), 'has_token' => $settings->hasToken(), 'connected' => false,
            'name' => null, 'scopes' => [], 'version' => null, 'error' => null,
        ];

        $client = $settings->client(timeout: 3, retries: 0);
        if (! $client) {
            return $status;
        }

        try {
            $me = $client->me();
            $status['connected'] = true;
            $status['name'] = $me['user']['display_name'] ?? null;
            $status['scopes'] = array_values((array) ($me['scopes'] ?? []));
            $status['version'] = $me['version'] ?? null;
        } catch (FoghornException $e) {
            $status['error'] = $e->getMessage();
        }

        return $status;
    }

    /**
     * Show the form for creating a new resource.
     */
    // public function create()
    // {
    //     //
    // }

    // /**
    //  * Store a newly created resource in storage.
    //  */
    // public function store(Request $request)
    // {
    //     //
    // }

    // /**
    //  * Display the specified resource.
    //  */
    // public function show(User $user) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        $domain = DomainController::first()->dnsDomain;
        $rooms = Room::all();
        $roles = Role::all()->select('name', 'id')->toArray();

        return view('profile.profile', compact('user', 'domain', 'rooms', 'roles'));
    }

    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $validated = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $roleIds = array_map('intval', $validated['roles'] ?? []);

        if ((int) $user->id === 1) {
            $adminRoleId = Role::where('name', 'admin')->value('id');

            if ($adminRoleId) {
                $roleIds[] = (int) $adminRoleId;
            }
        }

        $user->syncRoles(array_unique($roleIds));

        return redirect()->back()->with('success', 'User roles updated successfully. ('.implode(', ', $user->getRoleNames()->toArray()).')');
    }

    /**
     * Update the user's room assignments.
     */
    public function updateRooms(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'rooms' => ['array'],
            'rooms.*' => ['integer', 'exists:rooms,id'],
        ]);

        if (empty($validated['rooms'])) {
            return redirect()->back()->withErrors(['error' => 'At least one room must be selected.']);
        }

        $roomIds = array_map('intval', $validated['rooms'] ?? []);

        $current = $user->managedRooms()->pluck('rooms.id')->all();

        $user->managedRooms()->detach(array_diff($current, $roomIds));

        $user->managedRooms()->attach(
            collect(array_diff($roomIds, $current))
                ->mapWithKeys(fn (int $id) => [$id => ['created_by' => auth()->id()]])
                ->all()
        );

        return redirect()->back()->with('success', 'User rooms updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::user()->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        } else {
            $user->delete();

            return redirect()->route('admin')->with('success', "User deleted successfully. ({$user->name})");
        }

    }
}
