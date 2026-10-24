<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DomainController;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse;

class AdminUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        if ($request->query('q')) {
            $users = User::where('name', 'LIKE', "%{$request->query('q')}%")
                ->orWhere('email', 'LIKE', "%{$request->query('q')}%")
                ->paginate(5)
                ->withQueryString();
        } else {
            $users = User::paginate(5);
        }
        $settings = Setting::all();
        $domain = DomainController::first()->dnsDomain;

        return view('admin.admin', compact('users', 'settings', 'domain'));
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

        return view('profile.profile', compact('user', 'domain', 'rooms'));
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * Update the user's permissions.
     */
    // public function updatePermissions(Request $request, User $user): RedirectResponse
    // {
    //     $accessFields = array_filter(
    //         array_keys($user->accessLevel->toArray()),
    //         fn ($key) => str_starts_with($key, 'access_')
    //     );

    //     $accessData = collect($accessFields)
    //         ->mapWithKeys(fn ($key) => [$key => $request->boolean($key)])
    //         ->toArray();

    //     if ($user->id === 1) {
    //         unset($accessData['access_admin']);
    //     }

    //     $rules = collect($accessData)
    //         ->mapWithKeys(fn ($value, $key) => [$key => ['required', 'boolean']])
    //         ->toArray();

    //     $validated = Validator::make($accessData, $rules)->validated();

    //     $user->accessLevel->update($validated);

    //     return redirect()->back()->with('success', 'User permissions updated successfully.');
    // }

    // todo update roles
    public function updateRoles(): string
    {
        return '';
    }

    /**
     * Update the user's room assignments.
     */
    public function updateRooms(Request $request, User $user): RedirectResponse
    {
        return redirect()->back()->withErrors(['error' => 'NYI']);
        // $validated = $request->validate([
        //     'rooms' => ['array'],
        //     'rooms.*' => ['integer', 'exists:rooms,id'],
        // ]);

        // $user->rooms()->sync($validated['rooms'] ?? []);

        // return redirect()->back()->with('success', 'User rooms updated successfully.');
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

            return redirect()->route('admin')->with('success', 'User deleted successfully. ('.$user->name.')');
        }

    }
}
