<?php

namespace App\Services\Foghorn;

use App\Models\FoghornAction;
use App\Models\Room;
use App\Models\User;
use App\Services\LoggerService as Logger;
use App\Services\RoomComputersService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Everything tomapp does through Foghorn: alerts, locks, recalls and the
 * look-ups behind the pages.
 *
 * A room's computers come from LDAP, and Foghorn is told to reach exactly
 * those names (one hostname rule each), so nothing spills into the room next
 * door. Each action is recorded as a FoghornAction (who did it, and where) and
 * in the audit log.
 *
 * Problems a person can fix (Foghorn not set up, no computers, Foghorn said no)
 * are thrown as ValidationException on the "foghorn" field, so they bounce back
 * to the form with the reason.
 */
class FoghornAlertService
{
    /** The alert fields a form may set. Foghorn checks them again. */
    public const ALERT_RULES = [
        'title' => ['required', 'string', 'max:120'],
        'message' => ['nullable', 'string', 'max:2000'],
        'level' => ['required', 'in:info,warning,critical'],
        'display' => ['required', 'in:corner,center,fullscreen'],
        'require_ack' => ['sometimes', 'boolean'],
        'sound' => ['sometimes', 'boolean'],
        // "More options"
        'icon' => ['nullable', 'string', 'max:20', 'alpha_dash'],
        'link' => ['nullable', 'url:http,https', 'max:500'],
        'display_seconds' => ['nullable', 'integer', 'between:0,86400'],
        'expires_minutes' => ['nullable', 'integer', 'between:1,10080'],
        'label' => ['nullable', 'string', 'max:24'],
        'accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        'dismiss_label' => ['nullable', 'string', 'max:30'],
        'sound_id' => ['nullable', 'string', 'max:64'],
        'sound_loop' => ['sometimes', 'boolean'],
        'responses' => ['nullable', 'array', 'max:4'],
        'responses.*' => ['nullable', 'string', 'max:30'],
    ];

    public const LOCK_RULES = [
        'lock_message' => ['nullable', 'string', 'max:500'],
        'duration_minutes' => ['required', 'integer', 'between:1,480'],
        'mode' => ['required', 'in:blank,freeze'],
    ];

    public function __construct(
        private readonly FoghornSettings $settings,
        private readonly RoomComputersService $computers,
    ) {}

    public function client(): FoghornClient
    {
        return $this->settings->client()
            ?? $this->fail('Foghorn is not set up. An administrator can connect it on the admin page.');
    }

    public function isConfigured(): bool
    {
        return $this->settings->isConfigured();
    }

    // ---- who may do what -------------------------------------------------------

    /** May this person send alerts ("control") or lock screens ("lock") to this audience? */
    public function allows(User $user, string $ability, FoghornAudience $audience): bool
    {
        if ($audience->isEveryone()) {
            return $user->can('alerts:everyone') && ($ability !== 'lock' || $user->can('alerts:lock screens'));
        }

        return $audience->rooms->isNotEmpty()
            && $audience->rooms->every(fn (Room $room): bool => Gate::forUser($user)->allows($ability, $room));
    }

    /** @return Collection<int, Room> the active rooms this person may send alerts to */
    public function roomsFor(User $user): Collection
    {
        if (! $user->can('access alerts')) {
            return collect();
        }

        $query = $user->can('alerts:all rooms') ? Room::query() : $user->managedRooms();

        return $query->where('room_active', true)->orderBy('room_name')->get();
    }

    // ---- targets -----------------------------------------------------------------

    /** @return array<string, mixed> the Foghorn target for an audience */
    public function target(FoghornAudience $audience): array
    {
        if ($audience->isEveryone()) {
            return ['all' => true];
        }
        if ($audience->computer !== null) {
            return FoghornClient::computers([$audience->computer]);
        }

        return $this->roomsTarget($audience->rooms);
    }

    /**
     * Every computer in these rooms, as one target.
     *
     * @param  Collection<int, Room>  $rooms
     * @return array{rules: list<array{field: string, pattern: string}>}
     */
    public function roomsTarget(Collection $rooms): array
    {
        $names = collect();
        foreach ($rooms as $room) {
            $roomNames = $this->computers->computerNames($room);
            if ($roomNames === null) {
                $this->fail("The computers in {$room->room_name} could not be read from the directory, so nothing was sent.");
            }
            $names = $names->merge($roomNames);
        }

        $names = $names->unique(fn (string $n): string => strtolower($n))->values();
        if ($names->isEmpty()) {
            $this->fail('There are no computers in '.($rooms->count() === 1 ? 'this room' : 'those rooms').' to send to.');
        }

        return FoghornClient::computers($names);
    }

    // ---- alerts ----------------------------------------------------------------------

    /**
     * The alert as Foghorn wants it (everything but the target), from fields
     * validated with ALERT_RULES. Empty optional fields are left out so
     * Foghorn's defaults apply.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function alertSpec(array $fields, ?string $bandLabel = null): array
    {
        $spec = [
            'title' => (string) $fields['title'],
            'message' => (string) ($fields['message'] ?? ''),
            'level' => $fields['level'],
            'display' => $fields['display'],
            'require_ack' => (bool) ($fields['require_ack'] ?? false),
            'sound' => (bool) ($fields['sound'] ?? false) || filled($fields['sound_id'] ?? null),
        ];

        foreach (['icon', 'link', 'accent', 'dismiss_label', 'sound_id'] as $key) {
            if (filled($fields[$key] ?? null)) {
                $spec[$key] = (string) $fields[$key];
            }
        }
        foreach (['display_seconds', 'expires_minutes'] as $key) {
            if (filled($fields[$key] ?? null) && (int) $fields[$key] > 0) {
                $spec[$key] = (int) $fields[$key];
            }
        }
        if ($spec['sound'] && ($fields['sound_loop'] ?? false)) {
            $spec['sound_loop'] = true;
        }

        $label = filled($fields['label'] ?? null) ? (string) $fields['label'] : $bandLabel;
        if (filled($label)) {
            $spec['label'] = mb_substr((string) $label, 0, 24);
        }

        /** @var array<int, mixed> $given */
        $given = (array) ($fields['responses'] ?? []);
        $responses = collect($given)->map(fn ($r): string => trim((string) $r))->filter()->values();
        if ($responses->isNotEmpty()) {
            // Reply buttons: Foghorn makes people pick one, so it needs acknowledging.
            $spec['responses'] = $responses->all();
            $spec['require_ack'] = true;
        }

        return $spec;
    }

    /**
     * Sends an alert and records it.
     *
     * @param  array<string, mixed>  $fields  validated with ALERT_RULES
     * @return array{action: FoghornAction, reach: int}
     */
    public function sendAlert(User $user, FoghornAudience $audience, array $fields): array
    {
        $spec = $this->alertSpec($fields, $audience->bandLabel());
        $title = (string) $spec['title'];
        unset($spec['title']);

        /** @var array<string, mixed> $result */
        $result = $this->attempt($user, $audience, 'foghorn_alert', "send Foghorn alert \"{$title}\" to {$audience->label()}", function () use ($audience, $title, $spec): array {
            $target = $this->target($audience);
            try {
                return $this->client()->send($title, $target, $spec, idempotencyKey: (string) str()->uuid());
            } catch (FoghornException $e) {
                $this->fail("Foghorn did not send the alert: {$e->getMessage()}");
            }
        });

        $action = FoghornAction::create([
            'kind' => FoghornAction::ALERT,
            'foghorn_id' => (string) ($result['alert']['id'] ?? ''),
            'user_id' => $user->id,
            'title' => $title,
        ] + $audience->actionAttributes());

        $this->log($user, $audience, 'foghorn_alert', "Sent Foghorn alert \"{$title}\" to {$audience->label()}");

        return ['action' => $action, 'reach' => (int) ($result['online_reach'] ?? 0)];
    }

    public function recall(User $user, FoghornAction $action): void
    {
        $audience = FoghornAudience::fromAction($action);
        $this->attempt($user, $audience, 'foghorn_recall', "recall Foghorn alert \"{$action->title}\" from {$action->target_label}", function () use ($action): void {
            try {
                $this->client()->recall($action->foghorn_id);
            } catch (FoghornException $e) {
                if ($e->status !== 404) {
                    $this->fail("Foghorn did not recall the alert: {$e->getMessage()}");
                }
            }
        });

        $action->update(['finished_at' => now()]);
        $this->log($user, $audience, 'foghorn_recall', "Recalled Foghorn alert \"{$action->title}\" from {$action->target_label}");
    }

    // ---- locks -------------------------------------------------------------------------

    /** @return array{action: FoghornAction, reach: int} */
    public function lock(User $user, FoghornAudience $audience, string $message, int $minutes, string $mode): array
    {
        /** @var array<string, mixed> $result */
        $result = $this->attempt($user, $audience, 'foghorn_lock', "lock the screens of {$audience->label()} for {$minutes} minutes", function () use ($audience, $message, $minutes, $mode): array {
            $target = $this->target($audience);
            try {
                return $this->client()->lock($target, $message, $minutes, $mode);
            } catch (FoghornException $e) {
                $this->fail("Foghorn did not lock the screens: {$e->getMessage()}");
            }
        });

        $action = FoghornAction::create([
            'kind' => FoghornAction::LOCK,
            'foghorn_id' => (string) ($result['lock']['id'] ?? ''),
            'user_id' => $user->id,
            'title' => $message !== '' ? $message : null,
            'ends_at' => now()->addMinutes($minutes),
        ] + $audience->actionAttributes());

        $this->log($user, $audience, 'foghorn_lock', "Locked the screens of {$audience->label()} for {$minutes} minutes");

        return ['action' => $action, 'reach' => (int) ($result['online_reach'] ?? 0)];
    }

    public function unlock(User $user, FoghornAction $action): void
    {
        $audience = FoghornAudience::fromAction($action);
        $this->attempt($user, $audience, 'foghorn_unlock', "unlock the screens of {$action->target_label}", function () use ($action): void {
            try {
                $this->client()->unlock($action->foghorn_id);
            } catch (FoghornException $e) {
                // 404: it already ended, or was lifted in Foghorn itself.
                if ($e->status !== 404) {
                    $this->fail("Foghorn did not unlock the screens: {$e->getMessage()}");
                }
            }
        });

        $action->update(['finished_at' => now()]);
        $this->log($user, $audience, 'foghorn_unlock', "Unlocked the screens of {$action->target_label}");
    }

    /**
     * May this person lift this lock? Whoever locked it, an admin, or anyone
     * who could lock the same place themselves.
     */
    public function canUnlock(User $user, FoghornAction $action): bool
    {
        return $action->canBeManagedBy($user)
            || ($action->target_type !== 'everyone' && $this->allows($user, 'lock', FoghornAudience::fromAction($action)));
    }

    /**
     * The locks in force on these rooms (or on one computer in them).
     *
     * @param  list<int>  $roomIds
     * @return Collection<int, FoghornAction>
     */
    public function activeLocksFor(array $roomIds, ?string $computer = null): Collection
    {
        return FoghornAction::activeLocks()
            ->latest()
            ->get()
            ->filter(function (FoghornAction $lock) use ($roomIds, $computer): bool {
                if ($lock->target_type === 'everyone') {
                    return true;
                }
                $overlaps = array_intersect($lock->room_ids ?? [], $roomIds) !== [];
                if ($computer === null) {
                    return $overlaps;
                }

                return $overlaps && ($lock->computer === null || strcasecmp($lock->computer, $computer) === 0);
            })
            ->values();
    }

    // ---- look-ups for the pages ----------------------------------------------------------

    /**
     * What Foghorn knows about each computer, keyed by lower-case hostname, or
     * null when it cannot say (not set up, unreachable, or no "read" scope).
     * Cached briefly: room pages ask for all their computers at once.
     *
     * @return array<string, array<string, mixed>>|null
     */
    public function computerStatuses(): ?array
    {
        $client = $this->settings->client(timeout: 3, retries: 0);
        if (! $client) {
            return null;
        }

        try {
            /** @var array<string, array<string, mixed>> */
            return Cache::remember('foghorn:clients', 10, fn (): array => collect($client->clients())
                ->keyBy(fn (array $c): string => strtolower((string) ($c['hostname'] ?? '')))
                ->all());
        } catch (FoghornException) {
            return null;
        }
    }

    /**
     * Templates, sounds and icons for the alert form's "More options". Empty
     * lists when Foghorn cannot be asked; the form still works without them.
     *
     * @return array{templates: list<array<string, mixed>>, sounds: list<array<string, mixed>>, icons: list<string>}
     */
    public function formOptions(): array
    {
        $empty = ['templates' => [], 'sounds' => [], 'icons' => []];
        $client = $this->settings->client(timeout: 3, retries: 0);
        if (! $client) {
            return $empty;
        }

        try {
            /** @var array{templates: list<array<string, mixed>>, sounds: list<array<string, mixed>>, icons: list<string>} */
            return Cache::remember('foghorn:form-options', 300, fn (): array => [
                'templates' => $client->templates(),
                'sounds' => $client->sounds(),
                'icons' => array_keys((array) ($client->meta()['icons'] ?? [])),
            ]);
        } catch (FoghornException) {
            return $empty;
        }
    }

    // ---- plumbing -------------------------------------------------------------------------

    /**
     * Runs something that asks Foghorn to act, logging the attempt first and,
     * if it fails, the failure and why. The caller logs the success.
     *
     * @template T
     *
     * @param  string  $what  what is being tried, e.g. 'lock the screens of Room 1'
     * @param  callable(): T  $run
     * @return T
     */
    public function attempt(User $user, FoghornAudience $audience, string $action, string $what, callable $run): mixed
    {
        $this->log($user, $audience, $action, "Trying to {$what}", 'attempt');

        try {
            return $run();
        } catch (\Throwable $e) {
            $reason = $e instanceof ValidationException
                ? (string) collect($e->errors())->flatten()->first()
                : $e->getMessage();
            $this->log($user, $audience, $action, "Failed to {$what}: {$reason}", 'fail');

            throw $e;
        }
    }

    /** @param  'attempt'|'fail'|'success'  $stage */
    public function log(User $user, FoghornAudience $audience, string $action, string $content, string $stage = 'success'): void
    {
        $rooms = $audience->isEveryone() || $audience->rooms->isEmpty() ? [null] : $audience->rooms->all();

        foreach ($rooms as $room) {
            match ($stage) {
                'attempt' => Logger::foghornAttempt($user, $room, $action, $content),
                'fail' => Logger::foghornFail($user, $room, $action, $content),
                default => Logger::foghorn($user, $room, $action, $content),
            };
        }
    }

    public function fail(string $message): never
    {
        throw ValidationException::withMessages(['foghorn' => $message]);
    }
}
