<?php

namespace App\Http\Controllers;

use App\Models\DomainController;
use App\Models\Meta;
use App\Models\User;
use App\Services\NewLdapConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use LdapRecord\Auth\BindException;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use Symfony\Component\HttpFoundation\RedirectResponse;

class SetupController extends Controller
{
    public function index(): View
    {
        return view("setup");
    }

    public function testLdap(Request $request): JsonResponse
    {
        $user = Auth::user();
        $canUseSavedPassword = $user instanceof User && ($user->hasRole("admin") || $user->can("access admin"));

        $validated = $request->validate([
            "ip_address" => ["required", "string"],
            "port" => ["required", "integer"],
            "domain_name" => ["required", "string"],
            "username" => ["required", "string"],
            "ldap_password" => $canUseSavedPassword ? ["nullable", "string"] : ["required", "string"],
            "use_tls" => ["boolean"],
            "use_starttls" => ["boolean"],
            "skip_certificate_verification" => ["boolean"]
        ]);

        if (
            (($validated["use_tls"] ?? false) && ($validated["use_starttls"] ?? false)) ||
            (!($validated["use_tls"] ?? false) && !($validated["use_starttls"] ?? false))
        ) {
            return response()->json(
                [
                    "success" => false,
                    "message" => "Choose either LDAPS or StartTLS."
                ],
                422
            );
        }

        try {
            $connection = app(Connection::class);
            $connection->setConfiguration([
                "hosts" => [$validated["ip_address"]],
                "port" => (int) $validated["port"],
                "base_dn" => $validated["domain_name"],
                "username" => $validated["username"],
                "password" => $validated["ldap_password"] ?? DomainController::firstOrFail()->password,

                "use_tls" => (bool) ($validated["use_tls"] ?? false),
                "use_starttls" => (bool) ($validated["use_starttls"] ?? false),
                "options" =>
                    $validated["skip_certificate_verification"] ?? false
                        ? [
                            LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER
                        ]
                        : []
            ]);

            $connection->connect();

            $baseDn = $connection->query()->setDn($validated["domain_name"])->read()->first();

            if (!$baseDn) {
                return response()->json(
                    [
                        "success" => false,
                        "message" => "Could not read the LDAP directory or detect its type."
                    ],
                    422
                );
            }

            $directoryType = NewLdapConnection::detectDirectoryType($connection);

            return response()->json([
                "success" => true,
                "message" => "Connection successful.",
                "directory_type" => $directoryType
            ]);
        } catch (BindException $e) {
            return response()->json(["success" => false, "message" => "Bind failed: {$e->getMessage()}."], 422);
        } catch (ConnectionException) {
            return response()->json(
                [
                    "success" => false,
                    "message" => "Could not connect to the LDAP server. Check the address, port, and TLS settings."
                ],
                422
            );
        } catch (LdapRecordException) {
            return response()->json(
                [
                    "success" => false,
                    "message" => "Could not read the LDAP directory or detect its type."
                ],
                422
            );
        } catch (\Throwable) {
            return response()->json(
                [
                    "success" => false,
                    "message" => "Could not verify the LDAP directory."
                ],
                422
            );
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            "name" => ["required", "string", "max:255"],
            "email" => ["required", "email", "unique:users"],
            "password" => ["required", "confirmed", "min:8"],
            "ip_address" => ["required", "string"],
            "port" => ["required", "integer"],
            "domain_name" => ["required", "string"],
            "username" => ["required", "string"],
            "ldap_password" => ["required", "string"],
            "use_starttls" => ["boolean"],
            "use_tls" => ["boolean"],
            "skip_certificate_verification" => ["boolean"],
            "directory_type" => ["required", "string", "in:openldap,activedirectory"]
        ]);

        // Commit the first admin, directory settings, and setup marker together so partial setup cannot unlock the app.
        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                "name" => $validated["name"],
                "email" => $validated["email"],
                "password" => Hash::make($validated["password"])
            ]);

            DomainController::create([
                "domain_name" => $validated["domain_name"],
                "ip_address" => $validated["ip_address"],
                "port" => $validated["port"],
                "username" => $validated["username"],
                "password" => $validated["ldap_password"],
                "use_starttls" => (bool) ($validated["use_starttls"] ?? false),
                "use_tls" => (bool) ($validated["use_tls"] ?? false),
                "skip_certificate_verification" => (bool) ($validated["skip_certificate_verification"] ?? false),
                "directory_type" => $validated["directory_type"]
            ]);

            Meta::set("setup_complete", 1);
            $user->assignRole("admin");
            $user->logged_in_at = now();
            $user->saveOrFail();

            return $user;
        });

        Cache::forget("setup_complete");

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route("welcome")
            ->with("success", "Setup complete! Welcome to " . config("app.name") . ".");
    }
}
