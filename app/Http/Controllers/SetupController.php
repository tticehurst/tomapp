<?php

namespace App\Http\Controllers;

use App\Models\DomainController;
use App\Models\Meta;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use LdapRecord\Auth\BindException;
use LdapRecord\Connection;
use Symfony\Component\HttpFoundation\RedirectResponse;

class SetupController extends Controller
{
    public function index(): View
    {
        return view('setup');
    }

    public function testLdap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ip_address' => ['required', 'string'],
            'port' => ['required', 'integer'],
            'domain_name' => ['required', 'string'],
            'username' => ['required', 'string'],
            'ldap_password' => ['required', 'string'],
            'use_tls' => ['boolean'],
            'use_starttls' => ['boolean'],
            'skip_certificate_verification' => ['boolean'],
        ]);

        try {
            $connection = app(Connection::class);
            $connection->setConfiguration([
                'hosts' => [$validated['ip_address']],
                'port' => (int) $validated['port'],
                'base_dn' => $validated['domain_name'],
                'username' => $validated['username'],
                'password' => $validated['ldap_password'],
                'use_starttls' => (bool) ($validated['use_starttls'] ?? true),
                'use_tls' => (bool) ($validated['use_tls'] ?? false),
                'use_starttls' => (bool) ($validated['use_starttls'] ?? false),
                'options' => ($validated['skip_certificate_verification'] ?? false) ? [
                    LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER,
                ] : [],
            ]);

            $connection->connect();

            // Detect directory type by querying the rootDSE.
            // 'forestFunctionality' is an attribute exclusive to Active Directory.
            $directoryType = 'openldap';
            try {
                $rootDse = $connection->query()->setDn('')->read()->whereHas('objectclass')->first();
                if ($rootDse && ! empty($rootDse['forestfunctionality'])) {
                    $directoryType = 'activedirectory';
                }
            } catch (\Throwable) {
                // If rootDSE query fails for any reason, default to openldap
            }

            return response()->json([
                'success' => true,
                'message' => 'Connection successful.',
                'directory_type' => $directoryType,
            ]);
        } catch (BindException $e) {
            return response()->json(['success' => false, 'message' => 'Bind failed: '.$e->getMessage().'.'], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Could not reach domain controller: '.$e->getMessage()], 422);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users'],
            'password' => ['required', 'confirmed', 'min:8'],
            'ip_address' => ['required', 'string'],
            'port' => ['required', 'integer'],
            'domain_name' => ['required', 'string'],
            'username' => ['required', 'string'],
            'ldap_password' => ['required', 'string'],
            'use_starttls' => ['boolean'],
            'use_tls' => ['boolean'],
            'skip_certificate_verification' => ['boolean'],
            'directory_type' => ['required', 'string', 'in:openldap,activedirectory'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        DomainController::create([
            'domain_name' => $validated['domain_name'],
            'ip_address' => $validated['ip_address'],
            'port' => $validated['port'],
            'username' => $validated['username'],
            'password' => $validated['ldap_password'],
            'use_starttls' => (bool) ($validated['use_starttls'] ?? false),
            'use_tls' => (bool) ($validated['use_tls'] ?? false),
            'skip_certificate_verification' => (bool) ($validated['skip_certificate_verification'] ?? false),
            'directory_type' => $validated['directory_type'],
        ]);

        Meta::set('setup_complete', 1);
        Cache::forget('setup_complete');

        Auth::login($user);
        $user->logged_in_at = now();

        $user->accessLevel->access_admin = 1;
        $user->accessLevel->save();

        $user->save();

        return redirect()->route('welcome')->with('success', 'Setup complete! Welcome to '.config('app.name').'.');
    }
}
