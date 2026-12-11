<?php

namespace App\Services\Foghorn;

use App\Models\Meta;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Where tomapp keeps its connection to Foghorn.
 *
 * Stored in the meta table, not settings: the admin Settings card lists every
 * settings row as an editable text box, and the token must never be shown.
 * The token is encrypted with the app key.
 */
class FoghornSettings
{
    public const URL_KEY = 'foghorn_url';

    public const TOKEN_KEY = 'foghorn_token';

    public function url(): ?string
    {
        $url = Meta::get(self::URL_KEY);

        return filled($url) ? rtrim((string) $url, '/') : null;
    }

    public function token(): ?string
    {
        $stored = Meta::get(self::TOKEN_KEY);
        if (blank($stored)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $stored);
        } catch (DecryptException) {
            // The app key changed since the token was saved.
            return null;
        }
    }

    public function hasToken(): bool
    {
        return $this->token() !== null;
    }

    public function isConfigured(): bool
    {
        return $this->url() !== null && $this->hasToken();
    }

    /** Saves the address, and the token if one is given (null keeps the current one). */
    public function save(string $url, ?string $token): void
    {
        Meta::set(self::URL_KEY, rtrim($url, '/'));
        if (filled($token)) {
            Meta::set(self::TOKEN_KEY, Crypt::encryptString($token));
        }
    }

    public function forget(): void
    {
        Meta::whereIn('key', [self::URL_KEY, self::TOKEN_KEY])->delete();
    }

    /**
     * A client for the saved settings, or null when Foghorn is not set up.
     * Pages that only look something up pass a short timeout and no retries,
     * so a Foghorn outage cannot make them hang.
     */
    public function client(int $timeout = 10, int $retries = 2): ?FoghornClient
    {
        $url = $this->url();
        $token = $this->token();

        return $url !== null && $token !== null ? new FoghornClient($url, $token, $timeout, $retries) : null;
    }
}
