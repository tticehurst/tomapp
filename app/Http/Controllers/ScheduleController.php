<?php

namespace App\Http\Controllers;

use App\Models\FoghornAction;
use App\Models\Room;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\Foghorn\FoghornAudience;
use App\Services\Foghorn\FoghornException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Scheduled Foghorn alerts: once at a date and time, or every week.
 *
 * Foghorn keeps and runs the schedule; tomapp remembers who made it. A room's
 * computers are looked up when the schedule is saved, so re-save it if a
 * room's computers change.
 */
class ScheduleController extends Controller
{
    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'];

    public function __construct(private readonly FoghornAlertService $foghorn) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $actions = FoghornAction::visibleTo($user)
            ->where('kind', FoghornAction::SCHEDULE)
            ->whereNull('finished_at')
            ->with('user:id,name')
            ->latest()
            ->get();

        // Foghorn's view of each: next and last run, last error, paused or not.
        $live = null;
        $error = null;
        if ($this->foghorn->isConfigured()) {
            try {
                $live = collect($this->foghorn->client()->schedules())->keyBy('id')->all();
            } catch (FoghornException $e) {
                $error = $e->getMessage();
            }
        }

        return view('alerts.schedules', [
            'schedules' => $actions,
            'live' => $live,
            'error' => $error,
            'rooms' => $this->foghorn->roomsFor($user),
            'canSendToEveryone' => $user->can('alerts:everyone'),
            'foghornReady' => $this->foghorn->isConfigured(),
            'formOptions' => $this->foghorn->formOptions(),
            'days' => self::DAYS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate(FoghornAlertService::ALERT_RULES + [
            'name' => ['nullable', 'string', 'max:80'],
            'audience' => ['required', 'in:rooms,everyone'],
            'rooms' => ['required_if:audience,rooms', 'array'],
            'rooms.*' => ['integer'],
            'when' => ['required', 'in:once,weekly'],
            'once' => ['required_if:when,once', 'nullable', 'date_format:Y-m-d\TH:i', 'after:now'],
            'days' => ['required_if:when,weekly', 'array'],
            'days.*' => ['integer', 'between:0,6'],
            'time' => ['required_if:when,weekly', 'nullable', 'date_format:H:i'],
        ], [
            'rooms.required_if' => 'Choose at least one room.',
            'days.required_if' => 'Choose at least one day.',
            'once.after' => 'Choose a time that has not passed yet.',
        ]);

        if ($validated['audience'] === 'everyone') {
            $audience = FoghornAudience::everyone();
        } else {
            $ids = array_values(array_unique(array_map('intval', (array) $validated['rooms'])));
            $rooms = Room::whereIn('id', $ids)->orderBy('room_name')->get();
            abort_if($rooms->count() !== count($ids), 403);
            $audience = FoghornAudience::rooms($rooms);
        }
        abort_unless($this->foghorn->allows($user, 'control', $audience), 403);

        $spec = $this->foghorn->alertSpec($validated, $audience->bandLabel());
        $name = filled($validated['name'] ?? null) ? (string) $validated['name'] : (string) $spec['title'];
        $when = $validated['when'] === 'once'
            ? ['once' => $validated['once']]
            : ['days' => array_values(array_map('intval', (array) $validated['days'])), 'time' => $validated['time']];

        /** @var array<string, mixed> $schedule */
        $schedule = $this->foghorn->attempt($user, $audience, 'foghorn_schedule', "schedule Foghorn alert \"{$name}\" for {$audience->label()}", function () use ($audience, $spec, $name, $when): array {
            $body = ['name' => $name, 'spec' => $spec + ['target' => $this->foghorn->target($audience)]] + $when;
            try {
                return $this->foghorn->client()->createSchedule($body);
            } catch (FoghornException $e) {
                $this->foghorn->fail("Foghorn did not save the schedule: {$e->getMessage()}");
            }
        });

        FoghornAction::create([
            'kind' => FoghornAction::SCHEDULE,
            'foghorn_id' => (string) ($schedule['id'] ?? ''),
            'user_id' => $user->id,
            'title' => $name,
        ] + $audience->actionAttributes());
        $this->foghorn->log($user, $audience, 'foghorn_schedule', "Scheduled Foghorn alert \"{$name}\" for {$audience->label()}");

        return back()->with('success', "Scheduled \"{$name}\" for {$audience->label()}.");
    }

    /** Pause or resume. Foghorn wants the whole schedule back, with "enabled" changed. */
    public function toggle(Request $request, FoghornAction $action): RedirectResponse
    {
        $this->authorizeSchedule($request, $action);
        $user = $request->user();
        $audience = FoghornAudience::fromAction($action);

        /** @var bool|null $enabled */
        $enabled = $this->foghorn->attempt($user, $audience, 'foghorn_schedule_toggle', "pause or resume the schedule \"{$action->title}\"", function () use ($action): ?bool {
            $client = $this->foghorn->client();
            try {
                $current = collect($client->schedules())->firstWhere('id', $action->foghorn_id);
                if (! $current) {
                    return null;
                }
                $enabled = ! ($current['enabled'] ?? true);
                $body = ['name' => $current['name'], 'spec' => $current['spec'], 'enabled' => $enabled]
                    + (filled($current['once'] ?? null) ? ['once' => $current['once']] : ['days' => $current['days'], 'time' => $current['time']]);
                $client->updateSchedule($action->foghorn_id, $body);

                return $enabled;
            } catch (FoghornException $e) {
                $this->foghorn->fail("Foghorn did not change the schedule: {$e->getMessage()}");
            }
        });

        if ($enabled === null) {
            $action->update(['finished_at' => now()]);
            $this->foghorn->log($user, $audience, 'foghorn_schedule_toggle', "Failed to pause or resume the schedule \"{$action->title}\": it no longer exists in Foghorn", 'fail');

            return back()->withErrors(['foghorn' => 'That schedule no longer exists in Foghorn.']);
        }

        $done = $enabled ? 'resumed' : 'paused';
        $this->foghorn->log($user, $audience, 'foghorn_schedule_toggle', ucfirst($done)." the schedule \"{$action->title}\"");

        return back()->with('success', "\"{$action->title}\" {$done}.");
    }

    public function run(Request $request, FoghornAction $action): RedirectResponse
    {
        $this->authorizeSchedule($request, $action);
        $user = $request->user();
        $audience = FoghornAudience::fromAction($action);

        /** @var array<string, mixed> $result */
        $result = $this->foghorn->attempt($user, $audience, 'foghorn_schedule_run', "send the scheduled alert \"{$action->title}\" to {$action->target_label} now", function () use ($action): array {
            try {
                return $this->foghorn->client()->runSchedule($action->foghorn_id);
            } catch (FoghornException $e) {
                $this->foghorn->fail("Foghorn did not send it: {$e->getMessage()}");
            }
        });

        // Its alert goes in the history like any other.
        FoghornAction::create([
            'kind' => FoghornAction::ALERT,
            'foghorn_id' => (string) ($result['alert']['id'] ?? ''),
            'user_id' => $user->id,
            'title' => (string) ($result['alert']['spec']['title'] ?? $action->title),
            'target_type' => $action->target_type,
            'target_label' => $action->target_label,
            'room_ids' => $action->room_ids,
            'computer' => $action->computer,
        ]);
        $this->foghorn->log($user, $audience, 'foghorn_schedule_run', "Sent the scheduled alert \"{$action->title}\" to {$action->target_label} now");

        return back()->with('success', "Sent \"{$action->title}\" to {$action->target_label} now.");
    }

    public function destroy(Request $request, FoghornAction $action): RedirectResponse
    {
        $this->authorizeSchedule($request, $action);
        $user = $request->user();
        $audience = FoghornAudience::fromAction($action);

        $this->foghorn->attempt($user, $audience, 'foghorn_schedule_delete', "delete the schedule \"{$action->title}\"", function () use ($action): void {
            try {
                $this->foghorn->client()->deleteSchedule($action->foghorn_id);
            } catch (FoghornException $e) {
                if ($e->status !== 404) {
                    $this->foghorn->fail("Foghorn did not delete the schedule: {$e->getMessage()}");
                }
            }
        });
        $action->update(['finished_at' => now()]);
        $this->foghorn->log($user, $audience, 'foghorn_schedule_delete', "Deleted the schedule \"{$action->title}\"");

        return back()->with('success', "Deleted the schedule \"{$action->title}\".");
    }

    private function authorizeSchedule(Request $request, FoghornAction $action): void
    {
        abort_unless($action->kind === FoghornAction::SCHEDULE && $action->finished_at === null, 404);
        abort_unless($action->canBeManagedBy($request->user()), 403);
    }
}
