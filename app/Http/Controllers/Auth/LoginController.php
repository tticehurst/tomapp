<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Ldap\LdapUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use LdapRecord\Auth\BindException;
use LdapRecord\Container;

class LoginController extends Controller
{
    public function index()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        if ($request->input('auth_type') === 'ldap') {
            return $this->ldapLogin($request);
        }

        return $this->localLogin($request);
    }

    protected function localLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            Auth::user()->logged_in_at = now();
            Auth::user()->save();

            return redirect()->intended('/')->with('success', 'Welcome back '.Auth::user()->name.'!');
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    protected function ldapLogin(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required'],
        ]);

        try {
            $ldapUser = LdapUser::where('samaccountname', $validated['username'])->first();

            if (! $ldapUser) {
                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'These credentials do not match our records.']);
            }

            $authenticated = Container::getDefaultConnection()
                ->auth()
                ->attempt($ldapUser->getDn(), $validated['password']);

            if (! $authenticated) {
                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'These credentials do not match our records.']);
            }

            $email = $ldapUser->getFirstAttribute('mail');

            if (! $email) {
                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'Your LDAP account does not have an email address configured.']);
            }

            $name = $ldapUser->getName() ?? $validated['username'];

            $existingUser = User::where('email', $email)->first();

            if ($existingUser && ! $existingUser->ldap) {
                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'An account with this email already exists. Please sign in using local login.']);
            }

            $localUser = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(str()->random(32)),
                    'ldap' => true,
                ]
            );

            Auth::login($localUser, $request->boolean('remember'));
            $request->session()->regenerate();

            $localUser->logged_in_at = now();
            $localUser->save();

            return redirect()->intended('/')->with('success', 'Welcome back '.$localUser->name.'!');
        } catch (BindException $e) {
            return back()
                ->withInput($request->only('username', 'auth_type'))
                ->withErrors(['username' => 'LDAP authentication failed. Please check your credentials.']);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out!');
    }
}
