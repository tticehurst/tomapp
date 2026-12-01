<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Foghorn\FoghornClient;
use App\Services\Foghorn\FoghornException;
use App\Services\Foghorn\FoghornSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminFoghornController extends Controller
{
    /** The scopes tomapp uses: send alerts, lock screens, and see who is online. */
    public const WANTED_SCOPES = ['send', 'lock', 'read'];

    /** Saves the Foghorn address and token, after checking that they work. */
    public function update(Request $request, FoghornSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'foghorn_url' => ['required', 'url:http,https', 'max:255'],
            'foghorn_token' => [$settings->hasToken() ? 'nullable' : 'required', 'string', 'max:255'],
        ]);

        $url = rtrim($validated['foghorn_url'], '/');
        $token = $validated['foghorn_token'] ?? $settings->token();

        try {
            $me = (new FoghornClient($url, (string) $token, timeout: 5, retries: 0))->me();
        } catch (FoghornException $e) {
            $message = "Not saved, because Foghorn did not accept the connection: {$e->getMessage()}";
            if ($e->error === 'unreachable' && self::isLoopback($url)) {
                // The usual mistake when tomapp runs in Docker: localhost is the container itself.
                $message .= ' This address means "this machine", which for tomapp in Docker is its own container, not the PC.'
                    .' If Foghorn runs on the same PC, use http://host.docker.internal:'.(parse_url($url, PHP_URL_PORT) ?? 80).' instead.';
            }

            return back()->withInput()->withErrors(['foghorn_url' => $message]);
        }

        if (! ($me['via_token'] ?? false)) {
            return back()->withInput()->withErrors(['foghorn_token' => 'Not saved: use an API token (fh_…) from Foghorn → Settings → API tokens.']);
        }

        $settings->save($url, $validated['foghorn_token'] ?? null);

        $name = $me['user']['display_name'] ?? $me['user']['username'] ?? 'the token';
        $messages = ["Foghorn connected as {$name}."];
        $missing = array_diff(self::WANTED_SCOPES, (array) ($me['scopes'] ?? []));
        if ($missing !== []) {
            $messages[] = 'The token is missing the '.implode(', ', $missing).' '.str('scope')->plural(count($missing)).
                '; give it send, lock and read for everything to work.';
        }

        return back()->with('success', $messages);
    }

    private static function isLoopback(string $url): bool
    {
        $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));

        return $host === 'localhost' || $host === '::1' || str_starts_with($host, '127.');
    }

    public function destroy(FoghornSettings $settings): RedirectResponse
    {
        $settings->forget();

        return back()->with('success', 'Foghorn disconnected.');
    }
}
