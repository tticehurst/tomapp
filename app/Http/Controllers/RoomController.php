<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\RoomComputersService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    /** The home page: the active rooms the signed-in user manages. */
    public function index(Request $request, RoomComputersService $computers): View
    {
        $rooms = $request->user()
            ->managedRooms()
            ->where('room_active', true)
            ->orderBy('room_name')
            ->get();

        $computerCounts = $rooms->mapWithKeys(
            fn (Room $room): array => [$room->id => $computers->computerCount($room)]
        );

        return view('welcome', compact('rooms', 'computerCounts'));
    }

    /** One room: its computers (with who is on), and Foghorn alerts and locks. */
    public function show(Request $request, Room $room, RoomComputersService $computers, FoghornAlertService $foghorn): View
    {
        Gate::authorize('view', $room);

        $user = $request->user();
        $computerNames = $computers->computerNames($room);
        $foghornReady = $foghorn->isConfigured();
        $canControl = $user->can('control', $room);

        // What Foghorn knows about each PC (online, who is signed in), or null if it cannot say.
        $statuses = $foghornReady && $computerNames?->isNotEmpty() ? $foghorn->computerStatuses() : null;
        $online = $statuses === null ? null
            : $computerNames->filter(fn (string $n): bool => (bool) ($statuses[strtolower($n)]['online'] ?? false))->count();

        return view('rooms.rooms', [
            'room' => $room,
            'computerNames' => $computerNames,
            'statuses' => $statuses,
            'online' => $online,
            'foghornReady' => $foghornReady,
            'canControl' => $canControl,
            'canLock' => $user->can('lock', $room),
            'activeLocks' => $foghorn->activeLocksFor([$room->id]),
            'formOptions' => $canControl && $foghornReady ? $foghorn->formOptions() : null,
        ]);
    }
}
