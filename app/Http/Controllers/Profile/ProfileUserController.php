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
    /**
     * Display a listing of the resource.
     */
    // public function index()
    // {
    //     //
    // }

    // /**
    //  * Show the form for creating a new resource.
    //  */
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

    /**
     * Display the specified resource.
     */
    public function show(): View
    {
        $user = Auth::user();
        $domain = DomainController::first()->dnsDomain;
        $rooms = Room::all();

        $roles = Role::all()->select('name', 'id')->toArray();

        return view('profile.profile', compact('user', 'domain', 'roles', 'rooms'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    // public function edit()
    // {
    //     //
    // }

    // /**
    //  * Update the specified resource in storage.
    //  */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $isSelf = $request->user()->is($user);

        if ($user->ldap) {
            $validated = $request->validate([
                'profile_icon' => ['required', 'url:http,https'],
            ]);
        } else {
            $rules = [
                'email' => ['required', 'email', 'max:255', "unique:users,email,{$user->id}"],
                'profile_icon' => ['required', 'url:http,https'],
                'name' => ['required', 'string', 'max:255'],
            ];

            if ($isSelf) {
                $rules['password'] = ['nullable', Password::min(8)];
            }

            $validated = $request->validate($rules);

            if (blank($validated['password'] ?? null)) {
                unset($validated['password']);
            }
        }

        $user->update($validated);

        Logger::updatedProfile(Auth::user(), $user);

        return redirect()->back()->with('success', 'Profile updated successfully!');
    }

    // /**
    //  * Remove the specified resource from storage.
    //  */
    // public function destroy(string $id)
    // {
    //     //
    // }
}
