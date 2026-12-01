<?php

namespace App\Services\Foghorn;

use App\Models\FoghornAction;
use App\Models\Room;
use Illuminate\Support\Collection;

/**
 * Who an alert, lock or schedule goes to: some rooms, one computer in a room,
 * or every computer. Say who it is for; FoghornAlertService turns it into a
 * Foghorn target.
 */
final class FoghornAudience
{
    /** @param  Collection<int, Room>  $rooms */
    private function __construct(
        public readonly string $type,
        public readonly Collection $rooms,
        public readonly ?string $computer = null,
    ) {}

    /** @param  Collection<int, Room>  $rooms */
    public static function rooms(Collection $rooms): self
    {
        return new self('rooms', $rooms->values());
    }

    public static function room(Room $room): self
    {
        return self::rooms(collect([$room]));
    }

    /** One computer; $room is the room it sits in (for permissions, logs and labels). */
    public static function computer(Room $room, string $hostname): self
    {
        return new self('computer', collect([$room]), $hostname);
    }

    public static function everyone(): self
    {
        return new self('everyone', collect());
    }

    public function isEveryone(): bool
    {
        return $this->type === 'everyone';
    }

    /** "Lab 1", "Lab 1 and Lab 2", "LAB1-PC03 in Lab 1", "every computer". */
    public function label(): string
    {
        return match ($this->type) {
            'everyone' => 'every computer',
            'computer' => "{$this->computer} in {$this->rooms->first()?->room_name}",
            default => $this->rooms->pluck('room_name')->join(', ', ' and '),
        };
    }

    /** The word Foghorn shows in the alert's band, when it fits: the room's name. */
    public function bandLabel(): ?string
    {
        return $this->type !== 'everyone' && $this->rooms->count() === 1
            ? mb_substr((string) $this->rooms->first()?->room_name, 0, 24)
            : null;
    }

    /** @return list<int> */
    public function roomIds(): array
    {
        return $this->rooms->map(fn (Room $r): int => (int) $r->id)->values()->all();
    }

    /** @return array<string, mixed> what to store on a FoghornAction for this audience */
    public function actionAttributes(): array
    {
        return [
            'target_type' => $this->type,
            'target_label' => $this->label(),
            'room_ids' => $this->isEveryone() ? null : $this->roomIds(),
            'computer' => $this->computer,
        ];
    }

    /** Rebuilds the audience a stored action went to (rooms that no longer exist are left out). */
    public static function fromAction(FoghornAction $action): self
    {
        $rooms = Room::whereIn('id', $action->room_ids ?? [])->orderBy('room_name')->get();

        return match ($action->target_type) {
            'everyone' => self::everyone(),
            'computer' => new self('computer', $rooms, $action->computer),
            default => self::rooms($rooms),
        };
    }
}
