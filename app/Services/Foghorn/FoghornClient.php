<?php

namespace App\Services\Foghorn;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * A small client for the Foghorn desktop-alert API
 * (https://github.com/archie-paice/Foghorn, docs/API.md).
 *
 * Every method throws FoghornException with Foghorn's own explanation when the
 * server says no, or a plain one when it cannot be reached.
 */
class FoghornClient
{
    public function __construct(
        private readonly string $url,
        private readonly string $token,
        private readonly int $timeout = 10,
        private readonly int $retries = 2,
    ) {}

    /**
     * A target that reaches exactly these computers, by name.
     *
     * @param  iterable<string>  $hostnames
     * @return array{rules: list<array{field: string, pattern: string}>}
     */
    public static function computers(iterable $hostnames): array
    {
        $rules = [];
        foreach ($hostnames as $name) {
            $rules[] = ['field' => 'hostname', 'pattern' => $name];
        }

        return ['rules' => $rules];
    }

    /**
     * Who the token is and what it may do:
     * {"user": {"display_name": …}, "org_name": …, "version": …, "via_token": true, "scopes": […]}.
     *
     * @return array<string, mixed>
     */
    public function me(): array
    {
        return $this->call(fn (): Response => $this->http()->get('/api/me'));
    }

    /**
     * Sends an alert. Returns {"alert": {...}, "online_reach": n}.
     *
     * @param  array<string, mixed>  $target
     * @param  array<string, mixed>  $options  any field from Foghorn's API: message, level, display, require_ack, …
     * @return array<string, mixed>
     */
    public function send(string $title, array $target, array $options = [], ?string $idempotencyKey = null): array
    {
        $request = $this->http();
        if ($idempotencyKey !== null) {
            $request = $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        return $this->call(fn (): Response => $request->post('/api/alerts', ['title' => $title, 'target' => $target] + $options));
    }

    /**
     * How many computers a target reaches now, without sending anything:
     * {"online": n, "known": n, "sample": [...]}. Needs the "read" scope.
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    public function reach(array $target): array
    {
        return $this->call(fn (): Response => $this->http()->post('/api/reach', $target));
    }

    /**
     * Locks screens. Returns {"lock": {...}, "online_reach": n}. Needs the "lock" scope.
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    public function lock(array $target, string $message = '', int $minutes = 15, string $mode = 'blank'): array
    {
        return $this->call(fn (): Response => $this->http()->post('/api/locks', [
            'target' => $target, 'message' => $message, 'duration_minutes' => $minutes, 'mode' => $mode,
        ]));
    }

    /** @return array<string, mixed> */
    public function unlock(string $lockId): array
    {
        return $this->call(fn (): Response => $this->http()->post('/api/locks/'.rawurlencode($lockId).'/unlock'));
    }

    /**
     * One lock, with each computer's locked_at and released_at. "read" scope.
     *
     * @return array<string, mixed>
     */
    public function lockDetail(string $lockId): array
    {
        return $this->call(fn (): Response => $this->http()->get('/api/locks/'.rawurlencode($lockId)));
    }

    // ---- alerts after sending ("read" to look, "send" to recall) ---------------

    /**
     * One alert with its totals and a delivery per computer and user:
     * {"id", "spec", "status", "totals": {"sent","displayed","acked","responses"}, "deliveries": [...]}.
     *
     * @return array<string, mixed>
     */
    public function alert(string $alertId): array
    {
        return $this->call(fn (): Response => $this->http()->get('/api/alerts/'.rawurlencode($alertId)));
    }

    /** @return array<string, mixed> */
    public function recall(string $alertId): array
    {
        return $this->call(fn (): Response => $this->http()->post('/api/alerts/'.rawurlencode($alertId).'/recall'));
    }

    // ---- look-ups ("read" scope) ----------------------------------------------

    /**
     * Every computer that has checked in: hostname, user, ip, os, version,
     * last_seen, online, ...
     *
     * @return list<array<string, mixed>>
     */
    public function clients(): array
    {
        /** @var list<array<string, mixed>> */
        return array_values($this->call(fn (): Response => $this->http()->get('/api/clients')));
    }

    /**
     * Saved alert designs: [{"id", "name", "spec": {...}}].
     *
     * @return list<array<string, mixed>>
     */
    public function templates(): array
    {
        /** @var list<array<string, mixed>> */
        return array_values($this->call(fn (): Response => $this->http()->get('/api/templates')));
    }

    /**
     * Uploaded sounds: [{"id", "name", ...}].
     *
     * @return list<array<string, mixed>>
     */
    public function sounds(): array
    {
        /** @var list<array<string, mixed>> */
        return array_values($this->call(fn (): Response => $this->http()->get('/api/sounds')));
    }

    /**
     * What this server accepts: icons, levels, displays, lock modes, limits.
     *
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return $this->call(fn (): Response => $this->http()->get('/api/meta'));
    }

    // ---- schedules ("send" scope) ---------------------------------------------

    /**
     * Every schedule, with next_run, last_run, last_alert and last_error.
     *
     * @return list<array<string, mixed>>
     */
    public function schedules(): array
    {
        /** @var list<array<string, mixed>> */
        return array_values($this->call(fn (): Response => $this->http()->get('/api/schedules')));
    }

    /**
     * Creates a schedule: {"name", "spec", "once"} or {"name", "spec", "days", "time"}.
     *
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function createSchedule(array $schedule): array
    {
        return $this->call(fn (): Response => $this->http()->post('/api/schedules', $schedule));
    }

    /**
     * @param  array<string, mixed>  $schedule  the whole schedule, as for createSchedule (plus "enabled")
     * @return array<string, mixed>
     */
    public function updateSchedule(string $scheduleId, array $schedule): array
    {
        return $this->call(fn (): Response => $this->http()->put('/api/schedules/'.rawurlencode($scheduleId), $schedule));
    }

    /** @return array<string, mixed> */
    public function runSchedule(string $scheduleId): array
    {
        return $this->call(fn (): Response => $this->http()->post('/api/schedules/'.rawurlencode($scheduleId).'/run'));
    }

    public function deleteSchedule(string $scheduleId): void
    {
        $this->call(fn (): Response => $this->http()->delete('/api/schedules/'.rawurlencode($scheduleId)));
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->url)
            ->withToken($this->token)
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            // Connection hiccups are retried; Foghorn's own "no" (4xx) is not.
            ->retry($this->retries + 1, 300, fn (\Throwable $e): bool => ! $e instanceof RequestException, throw: false);
    }

    /**
     * @param  callable(): Response  $make
     * @return array<string, mixed>
     */
    private function call(callable $make): array
    {
        try {
            $response = $make();
        } catch (ConnectionException $e) {
            throw new FoghornException("Could not reach Foghorn at {$this->url}. Check the address and that the server is running.", 'unreachable');
        }

        if ($response->failed()) {
            throw new FoghornException(
                (string) ($response->json('message') ?? "Foghorn answered HTTP {$response->status()}."),
                (string) ($response->json('error') ?? 'http_'.$response->status()),
                $response->status(),
            );
        }

        /** @var array<string, mixed> */
        return $response->json() ?? [];
    }
}
