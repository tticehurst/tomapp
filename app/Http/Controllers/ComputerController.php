<?php

namespace App\Http\Controllers;

use App\Models\FoghornAction;
use App\Models\Room;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\RoomComputersService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** One computer: what Foghorn knows about it, and alerts and locks for just this PC. */
class ComputerController extends Controller
{
    public function show(Request $request, Room $room, string $computer, RoomComputersService $computers, FoghornAlertService $foghorn): View
    {
        Gate::authorize('view', $room);

        // Only computers the directory puts in this room, so the URL cannot reach elsewhere.
        $name = $computers->computerNames($room)?->first(fn (string $n): bool => strcasecmp($n, $computer) === 0);
        abort_if($name === null, 404);

        $user = $request->user();
        $statuses = $foghorn->isConfigured() ? $foghorn->computerStatuses() : null;
        $status = $statuses[strtolower($name)] ?? null;

        $recent = FoghornAction::visibleTo($user)
            ->where('created_at', '>', now()->subDays(7))
            ->latest()
            ->limit(30)
            ->get()
            ->filter(fn (FoghornAction $a): bool => $a->target_type === 'everyone'
                || ($a->computer !== null && strcasecmp($a->computer, $name) === 0)
                || ($a->computer === null && in_array($room->id, $a->room_ids ?? [], true)))
            ->take(10)
            ->values();

        return view('rooms.computer', [
            'room' => $room,
            'computer' => $name,
            'status' => $status,
            'statusKnown' => $statuses !== null,
            'foghornReady' => $foghorn->isConfigured(),
            'canControl' => $user->can('control', $room),
            'canLock' => $user->can('lock', $room),
            'activeLocks' => $foghorn->activeLocksFor([$room->id], $name),
            'recent' => $recent,
            'formOptions' => $user->can('control', $room) ? $foghorn->formOptions() : null,
        ]);
    }
}
