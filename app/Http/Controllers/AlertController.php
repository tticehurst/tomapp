<?php

namespace App\Http\Controllers;

use App\Models\FoghornAction;
use App\Models\Room;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\Foghorn\FoghornAudience;
use App\Services\Foghorn\FoghornException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The Alerts pages: send an alert or lock screens in one or more rooms (or,
 * with "alerts:everyone", every computer), and see what has been sent, how
 * it landed, and recall it.
 */
class AlertController extends Controller
{
    public function __construct(private readonly FoghornAlertService $foghorn) {}

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('alerts.create', [
            'rooms' => $this->foghorn->roomsFor($user),
            'canSendToEveryone' => $user->can('alerts:everyone'),
            'canLock' => $user->can('alerts:lock screens'),
            'foghornReady' => $this->foghorn->isConfigured(),
            'formOptions' => $this->foghorn->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $audience = $this->audience($request, 'control');
        $sent = $this->foghorn->sendAlert($request->user(), $audience, $request->validate(FoghornAlertService::ALERT_RULES));

        return redirect()->route('alerts.show', $sent['action'])
            ->with('success', "Alert sent to {$audience->label()}: on {$sent['reach']} ".Str::plural('computer', $sent['reach']).' now.');
    }

    public function lock(Request $request): RedirectResponse
    {
        $audience = $this->audience($request, 'lock');
        $validated = $request->validate(FoghornAlertService::LOCK_RULES);
        $minutes = (int) $validated['duration_minutes'];

        $locked = $this->foghorn->lock($request->user(), $audience, (string) ($validated['lock_message'] ?? ''), $minutes, $validated['mode']);

        return redirect()->route('locks.index')->with('success', 'Screens of '.$audience->label()." locked for {$minutes} ".
            Str::plural('minute', $minutes).": {$locked['reach']} ".Str::plural('computer', $locked['reach']).' on now.');
    }

    /** Alerts sent from tomapp: your own, or everyone's for admins. */
    public function index(Request $request): View
    {
        $alerts = FoghornAction::visibleTo($request->user())
            ->where('kind', FoghornAction::ALERT)
            ->with('user:id,name')
            ->latest()
            ->paginate(20);

        return view('alerts.index', ['alerts' => $alerts]);
    }

    /** One alert: Foghorn's live totals, replies, and each computer's delivery. */
    public function show(Request $request, FoghornAction $action): View
    {
        abort_unless($action->kind === FoghornAction::ALERT, 404);
        abort_unless($action->canBeManagedBy($request->user()), 403);

        $detail = null;
        $error = null;
        try {
            $detail = $this->foghorn->client()->alert($action->foghorn_id);
        } catch (FoghornException $e) {
            $error = $e->getMessage();
        }

        return view('alerts.show', ['action' => $action, 'detail' => $detail, 'error' => $error]);
    }

    public function recall(Request $request, FoghornAction $action): RedirectResponse
    {
        abort_unless($action->kind === FoghornAction::ALERT, 404);
        abort_unless($action->canBeManagedBy($request->user()), 403);

        $this->foghorn->recall($request->user(), $action);

        return back()->with('success', "Recalled \"{$action->title}\" from {$action->target_label}.");
    }

    /**
     * The rooms (or everyone) chosen on the form, after checking this person
     * may $ability ("control" to alert, "lock" to lock) every one of them.
     * Anything they may not reach is refused, not silently dropped.
     */
    private function audience(Request $request, string $ability): FoghornAudience
    {
        $validated = $request->validate([
            'audience' => ['required', 'in:rooms,everyone'],
            'rooms' => ['required_if:audience,rooms', 'array'],
            'rooms.*' => ['integer'],
        ], ['rooms.required_if' => 'Choose at least one room.']);

        if ($validated['audience'] === 'everyone') {
            $audience = FoghornAudience::everyone();
        } else {
            /** @var list<int> $ids */
            $ids = array_values(array_unique(array_map('intval', (array) ($validated['rooms'] ?? []))));
            $rooms = Room::whereIn('id', $ids)->orderBy('room_name')->get();
            abort_if($rooms->count() !== count($ids), 403);
            $audience = FoghornAudience::rooms($rooms);
        }

        abort_unless($this->foghorn->allows($request->user(), $ability, $audience), 403);

        return $audience;
    }
}
