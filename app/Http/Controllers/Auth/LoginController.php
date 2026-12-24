<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Setting;
use App\Models\User;
use App\Services\LoggerService as Logger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use LdapRecord\Auth\BindException;
use LdapRecord\LdapRecordException;
use Symfony\Component\HttpFoundation\Response;

class LoginController extends Controller
{
    public function __construct(private LoginResponseContract $loginResponse) {}

    public function index(): View
    {
        $localAuthEnabled = Setting::get("local_auth_enabled");

        return view("auth.login", compact("localAuthEnabled"));
    }

    public function store(Request $request): Response
    {
        // A fresh login attempt must not inherit a pending Fortify two-factor challenge.
        $request->session()->forget(["login.id", "login.remember"]);

        $data = $request->validate([
            "password" => ["required"],
            "auth_type" => ["required", "string", "lowercase", "in:local,ldap"],
            "email" => [$request->auth_type === "local" ? "required" : "nullable", "email"],
            "username" => [$request->auth_type === "ldap" ? "required" : "nullable", "string"]
        ]);

        if ($data["auth_type"] === "ldap") {
            return $this->ldapLogin($request, $data);
        } elseif (!Setting::get("local_auth_enabled")) {
            return back()
                ->withErrors(["auth_type" => "Local authentication is currently disabled."])
                ->onlyInput("auth_type");
        }

        return $this->localLogin($request, $data);
    }

    /**
     * @param  array{username: string, password: string, auth_type: string, email: null, username: string}  $data
     */
    private function ldapLogin(Request $request, array $data): Response
    {
        $directoryType = DomainController::first()->directory_type;
        $usernameAttr = $directoryType === "activedirectory" ? "samaccountname" : "uid";

        $credentials = [
            $usernameAttr => $data["username"],
            "password" => $data["password"]
        ];

        try {
            $ldapProvider = Auth::createUserProvider("ldap");
            /** @var LdapUser|null $ldapUser */
            $ldapUser = $ldapProvider->retrieveByCredentials($credentials);

            if (!$ldapUser || !$ldapProvider->validateCredentials($ldapUser, $credentials)) {
                Logger::failedLogin($data["username"], ldap: true);

                return back()
                    ->withInput($request->only("username", "auth_type"))
                    ->withErrors(["username" => "These credentials do not match our records."]);
            }

            $email = $ldapUser->getFirstAttribute("mail");

            if (!$email) {
                return back()
                    ->withInput($request->only("username", "auth_type"))
                    ->withErrors(["username" => "Your LDAP account does not have an email address configured."]);
            }

            $existingUser = User::where("email", $email)->first();

            if ($existingUser && !$existingUser->ldap) {
                return back()
                    ->withInput($request->only("username", "auth_type"))
                    ->withErrors([
                        "username" => "An account with this email already exists. Please use local authentication."
                    ]);
            }

            $name = $ldapUser->getName() ?? $data["username"];
            $ldapIdentifier = $ldapUser->getStableIdentifier();
            // Prefer the directory's stable ID so email/name changes do not create duplicate accounts.
            $existingUser =
                ($ldapIdentifier ? User::where("ldap_identifier", $ldapIdentifier)->first() : null) ??
                User::where("email", $email)->first();

            if ($existingUser && !$existingUser->ldap) {
                return back()
                    ->withInput($request->only("username", "auth_type"))
                    ->withErrors([
                        "username" => "An account with this email already exists. Please use local authentication."
                    ]);
            }

            $user = User::updateOrCreate($existingUser ? ["id" => $existingUser->id] : ["email" => $email], [
                "name" => $name,
                "email" => $email,
                "ldap" => true,
                "ldap_identifier" => $ldapIdentifier
            ]);

            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            if ($user->hasEnabledTwoFactorAuthentication()) {
                return $this->beginTwoFactorChallenge($request, $user);
            }

            Auth::login($user, $request->boolean("remember"));
            $request->session()->regenerate();

            return $this->loginResponse->toResponse($request);
        } catch (BindException | LdapRecordException) {
            return back()
                ->withInput($request->only("username", "auth_type"))
                ->withErrors(["username" => "LDAP authentication failed. Please check your bind."]);
        }
    }

    /**
     * @param  array{username: string, password: string, auth_type: string, email: string, username: string}  $data
     */
    private function localLogin(Request $request, array $data): Response
    {
        $credentials = [
            "email" => $data["email"],
            "password" => $data["password"]
        ];

        $user = User::where("email", $data["email"])->first();

        if ($user?->hasEnabledTwoFactorAuthentication()) {
            if (Auth::validate($credentials)) {
                return $this->beginTwoFactorChallenge($request, $user);
            }

            Logger::failedLogin($data["email"]);

            return back()
                ->withErrors(["email" => "These credentials do not match our records."])
                ->onlyInput("email");
        }

        if (Auth::attempt($credentials, $request->boolean("remember"))) {
            $request->session()->regenerate();

            return $this->loginResponse->toResponse($request);
        }

        Logger::failedLogin($data["email"]);

        return back()
            ->withErrors(["email" => "These credentials do not match our records."])
            ->onlyInput("email");
    }

    private function beginTwoFactorChallenge(Request $request, User $user): RedirectResponse
    {
        // Keep the user unauthenticated until Fortify verifies the second factor.
        $request->session()->regenerate();
        $request->session()->put([
            "login.id" => $user->getKey(),
            "login.remember" => $request->boolean("remember")
        ]);

        return redirect()->route("two-factor.login");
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

        return redirect()->route("welcome")->with("success", "You have been logged out!");
    }
}
