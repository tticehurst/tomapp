<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DomainController;
use App\Models\Setting;
use App\Models\User;
use App\Services\LdapConnectionService;
use App\Services\LoggerService;
use App\Support\LdapConnectionManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use LdapRecord\Auth\BindException;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminSettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $settings = Setting::all()->keyBy("key");

        $rules = ["settings" => ["required", "array"]];

        foreach ($settings as $key => $setting) {
            $validEntries = json_decode($setting->valid_entries ?? "", true);

            $rules["settings.$key"] = $validEntries
                ? ["sometimes", Rule::in($validEntries)]
                : ["sometimes", "nullable", "string"];
        }

        $validated = $request->validate($rules)["settings"];

        $normalise = fn(mixed $value): string => trim(str_replace("\r\n", "\n", (string) $value));

        DB::transaction(function () use ($settings, $validated, $normalise) {
            foreach ($validated as $key => $value) {
                $setting = $settings->get($key);

                if (!$setting) {
                    continue;
                }

                $value = $normalise($value);

                if ($normalise($setting->value) === $value) {
                    continue;
                }

                $setting->value = $value;
                $setting->updated_by = Auth::id();
                $setting->save();

                LoggerService::settingUpdate($key, $value, User::find($setting->updated_by));
            }
        });

        return redirect()->route("admin")->with("success", "Settings updated.");
    }

    public function updateLdap(Request $request, LdapConnectionService $ldap): RedirectResponse
    {
        $validated = $request->validate([
            "ip_address" => ["required", "string", "max:255"],
            "port" => ["required", "integer", "between:1,65535"],
            "domain_name" => ["required", "string", "max:255"],
            "username" => ["required", "string", "max:255"],
            "ldap_password" => ["nullable", "string", "max:255"],
            "use_tls" => ["sometimes", "boolean"],
            "use_starttls" => ["sometimes", "boolean"],
            "skip_certificate_verification" => ["sometimes", "boolean"]
        ]);

        if (($validated["use_tls"] ?? false) && ($validated["use_starttls"] ?? false)) {
            return back()
                ->withInput()
                ->withErrors([
                    "use_tls" => "Choose either LDAPS or StartTLS, not both."
                ]);
        }

        if (!($validated["use_tls"] ?? false) && !($validated["use_starttls"] ?? false)) {
            return back()
                ->withInput()
                ->withErrors([
                    "use_tls" => "Select either LDAPS or StartTLS."
                ]);
        }

        $domainController = DomainController::firstOrFail();
        $password = $validated["ldap_password"] ?? $domainController->password;

        try {
            $connection = $ldap->fromConfiguration([
                "ip_address" => $validated["ip_address"],
                "port" => (int) $validated["port"],
                "domain_name" => $validated["domain_name"],
                "username" => $validated["username"],
                "password" => $password,
                "use_tls" => (bool) ($validated["use_tls"] ?? false),
                "use_starttls" => (bool) ($validated["use_starttls"] ?? false),
                "skip_certificate_verification" => (bool) ($validated["skip_certificate_verification"] ?? false)
            ]);

            $connection->connect();
            $baseDn = $connection->query()->setDn($validated["domain_name"])->read()->first();

            if (!$baseDn) {
                return back()
                    ->withInput()
                    ->withErrors([
                        "domain_name" =>
                            "Could not read users from the LDAP directory. Check the domain and directory type."
                    ]);
            }

            $detectedDirectoryType = $ldap->detectDirectoryType($connection);

            $newDirectoryUsers = null;

            if ($domainController->domain_name !== $validated["domain_name"]) {
                $newDirectoryUsers = $ldap->getUserIdentifiers($connection, $detectedDirectoryType);
            }
        } catch (BindException) {
            return back()
                ->withInput()
                ->withErrors([
                    "ldap_password" => "LDAP bind failed. Check the username and password."
                ]);
        } catch (ConnectionException) {
            return back()
                ->withInput()
                ->withErrors([
                    "ip_address" => "Could not connect to the LDAP server. Check the address, port, and TLS settings."
                ]);
        } catch (LdapRecordException) {
            return back()
                ->withInput()
                ->withErrors([
                    "domain_name" =>
                        "Could not read users from the LDAP directory. Check the domain and directory type."
                ]);
        } catch (\Throwable) {
            return back()
                ->withInput()
                ->withErrors([
                    "domain_name" => "Could not verify the LDAP directory type."
                ]);
        }

        $domainController->fill([
            "ip_address" => $validated["ip_address"],
            "port" => $validated["port"],
            "domain_name" => $validated["domain_name"],
            "username" => $validated["username"],
            "use_tls" => (bool) ($validated["use_tls"] ?? false),
            "use_starttls" => (bool) ($validated["use_starttls"] ?? false),
            "skip_certificate_verification" => (bool) ($validated["skip_certificate_verification"] ?? false),
            "directory_type" => $detectedDirectoryType,
            "updated_by" => Auth::id()
        ]);

        if (($validated["ldap_password"] ?? null) !== null && $validated["ldap_password"] !== "") {
            $domainController->password = $password;
        }

        $domainController->saveOrFail();

        if ($newDirectoryUsers !== null) {
            $usersToDelete = User::query()->where("ldap", true);

            if ($newDirectoryUsers["identifiers"] !== []) {
                $usersToDelete->where(function ($query) use ($newDirectoryUsers): void {
                    $query
                        ->whereNull("ldap_identifier")
                        ->orWhereNotIn("ldap_identifier", $newDirectoryUsers["identifiers"]);
                });
            }

            if ($newDirectoryUsers["emails"] !== []) {
                $usersToDelete->whereNotIn("email", $newDirectoryUsers["emails"]);
            }

            $usersToDelete->delete();
        }

        LdapConnectionManager::registerFromDatabase();
        LdapConnectionManager::clearCachedStatus();

        return response()->redirectToRoute("admin")->with("success", "LDAP settings updated.");
    }
}
