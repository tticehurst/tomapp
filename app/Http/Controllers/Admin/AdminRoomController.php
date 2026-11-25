<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\ImportLDAPRoomsService;
use App\Services\RoomComputersService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class AdminRoomController extends Controller
{
    /** Runs the LDAP room import now, instead of waiting for the hourly one. */
    public function import(ImportLDAPRoomsService $importer): RedirectResponse
    {
        try {
            $result = $importer->import();
        } catch (Throwable $e) {
            return back()->withErrors(['rooms' => "The room import failed: {$e->getMessage()}"]);
        }

        if (! $result['success']) {
            return back()->withErrors(['rooms' => $result['message']]);
        }

        // Fresh computer lists too, now that the rooms may have moved.
        $computers = app(RoomComputersService::class);
        foreach (Room::all() as $room) {
            Cache::forget($computers->cacheKey($room));
        }

        $summary = isset($result['imported'])
            ? sprintf('%d new, %d updated, %d unchanged.', $result['imported'], $result['updated'] ?? 0, $result['skipped'] ?? 0)
            : '';

        return back()->with('success', trim("{$result['message']} {$summary}"));
    }

    /**
     * Turns a room on or off. An inactive room is hidden from its managers and
     * cannot be sent alerts. The import never switches a room back on by itself,
     * so this choice sticks; it only switches off rooms that leave the directory.
     */
    public function updateActive(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate(['room_active' => ['required', 'boolean']]);

        $room->update(['room_active' => (bool) $validated['room_active']]);

        return back()->with('success', "{$room->room_name} is now ".($room->room_active ? 'active' : 'inactive').'.');
    }

    /** Sets who manages a room. An empty list leaves it with no managers. */
    public function updateManagers(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'managers' => ['array'],
            'managers.*' => ['integer', 'exists:users,id'],
        ]);

        $wanted = array_map('intval', $validated['managers'] ?? []);
        $current = $room->managedBy()->pluck('users.id')->map(fn ($id): int => (int) $id)->all();

        $room->managedBy()->detach(array_diff($current, $wanted));
        $room->managedBy()->attach(
            collect(array_diff($wanted, $current))
                ->mapWithKeys(fn (int $id): array => [$id => ['created_by' => $request->user()->id]])
                ->all()
        );

        $count = count($wanted);

        return back()->with('success', "{$room->room_name} now has {$count} ".str('manager')->plural($count).'.');
    }
}
