<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Logger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use LdapRecord\Auth\BindException;
use LdapRecord\Models\Model;

class LoginController extends Controller
{
    public function index(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required'],
            'auth_type' => ['required', 'string', 'lowercase', 'in:local,ldap'],
            'email' => [$request->auth_type === 'local' ? 'required' : 'nullable', 'email'],
            'username' => [$request->auth_type === 'ldap' ? 'required' : 'nullable', 'string'],
        ]);

        if ($data['auth_type'] === 'ldap') {
            return $this->ldapLogin($request, $data);
        }

        return $this->localLogin($request, $data);

    }

    /**
     * @param  array{username: string, password: string, auth_type: string, email: null}  $data
     */
    private function ldapLogin(Request $request, array $data): RedirectResponse
    {
        $usernameAttribute = (string) config('auth.ldap.username_attribute', 'samaccountname');
        $emailAttribute = (string) config('auth.ldap.email_attribute', 'mail');
        $nameAttribute = (string) config('auth.ldap.name_attribute', 'cn');

        $credentials = [
            'username' => $data['username'],
            'password' => $data['password'],
        ];
        $ldapGuard = Auth::guard('ldap');
        $ldapAuthenticated = false;

        try {
            $ldapAuthenticated = $ldapGuard->attempt([
                $usernameAttribute => $credentials['username'],
                'password' => $credentials['password'],
            ]);

            if (! $ldapAuthenticated) {
                Logger::failedLogin($credentials['username'], true);

                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'These credentials do not match our records.']);
            }

            /** @var Model|null $ldapUser */
            $ldapUser = $ldapGuard->user();

            if (! $ldapUser) {
                Logger::failedLogin($credentials['username'], true);

                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'These credentials do not match our records.']);
            }

            $email = trim((string) ($ldapUser->getFirstAttribute($emailAttribute) ?? ''));

            if ($email === '') {
                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'Your LDAP account does not have an email address configured.']);
            }

            $existingUser = User::where('email', $email)->first();

            if ($existingUser && ! $existingUser->ldap) {
                return back()
                    ->withInput($request->only('username', 'auth_type'))
                    ->withErrors(['username' => 'An account with this email already exists. Please use local authentication.']);
            }

            $name = trim((string) ($ldapUser->getFirstAttribute($nameAttribute) ?? ''));

            if ($name === '') {
                $name = trim((string) ($ldapUser->getName() ?? ''));
            }

            if ($name === '') {
                $name = $credentials['username'];
            }
            $user = User::updateOrCreate([
                'email' => $email,
            ], [
                'name' => $name,
                'ldap' => true,
            ]);

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            $user->logged_in_at = now();
            $user->save();

            Logger::login($user);

            return redirect()->intended('/')->with('success', 'Welcome back '.$user->name.'!');

        } catch (BindException) {
            Logger::failedLogin($credentials['username'], true);

            return back()
                ->withInput($request->only('username', 'auth_type'))
                ->withErrors(['username' => 'LDAP authentication failed. Please check your credentials.']);
        } finally {
            if ($ldapAuthenticated) {
                $ldapGuard->logout();
            }
        }
    }

    /**
     * @param  array{username: null, password: string, auth_type: string, email: string}  $data
     */
    private function localLogin(Request $request, array $data): RedirectResponse
    {
        $credentials = [
            'email' => $data['email'],
            'password' => $data['password'],
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            Auth::user()->logged_in_at = now();
            Auth::user()->save();

            Logger::login(Auth::user());

            return redirect()->intended('/')->with('success', 'Welcome back '.Auth::user()->name.'!');
        }

        Logger::failedLogin($data['email']);

        return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user) {
            Logger::logout($user);
        }

        return redirect()->route('welcome')->with('success', 'You have been logged out!');
    }
}
