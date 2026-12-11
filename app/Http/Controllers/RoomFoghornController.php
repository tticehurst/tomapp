<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\Foghorn\FoghornAudience;
use App\Services\RoomComputersService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Foghorn alerts and screen locks for one room, or one computer in it, from their pages. */
class RoomFoghornController extends Controller
{
    public function __construct(
        private readonly FoghornAlertService $foghorn,
        private readonly RoomComputersService $computers,
    ) {}

    public function alert(Request $request, Room $room, ?string $computer = null): RedirectResponse
    {
        Gate::authorize('control', $room);
        $audience = $this->audience($room, $computer);

        $sent = $this->foghorn->sendAlert($request->user(), $audience, $request->validate(FoghornAlertService::ALERT_RULES));

        return back()->with('success', "Alert sent to {$audience->label()}: on {$sent['reach']} ".Str::plural('computer', $sent['reach']).' now.');
    }

    public function lock(Request $request, Room $room, ?string $computer = null): RedirectResponse
    {
        Gate::authorize('lock', $room);
        $audience = $this->audience($room, $computer);
        $validated = $request->validate(FoghornAlertService::LOCK_RULES);
        $minutes = (int) $validated['duration_minutes'];

        $locked = $this->foghorn->lock($request->user(), $audience, (string) ($validated['lock_message'] ?? ''), $minutes, $validated['mode']);

        return back()->with('success', 'Screens of '.$audience->label()." locked for {$minutes} ".Str::plural('minute', $minutes).
            ": {$locked['reach']} ".Str::plural('computer', $locked['reach']).' on now.');
    }

    /** The whole room, or one of its computers (which must really be in it). */
    private function audience(Room $room, ?string $computer): FoghornAudience
    {
        if ($computer === null) {
            return FoghornAudience::room($room);
        }

        $name = $this->computers->computerNames($room)
            ?->first(fn (string $n): bool => strcasecmp($n, $computer) === 0);
        abort_if($name === null, 404);

        return FoghornAudience::computer($room, $name);
    }
}
