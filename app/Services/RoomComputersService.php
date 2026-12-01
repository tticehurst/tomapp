<?php

namespace App\Services;

use App\Models\DomainController;
use App\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class RoomComputersService
{
    /** How long a room's computer list is cached, in seconds. */
    public const CACHE_SECONDS = 300;

    /**
     * The names of the computers directly in the room's OU, sorted.
     *
     * Read from LDAP and cached for a few minutes, because the home page asks
     * for every room the user manages. Returns null when they cannot be read
     * (no domain controller, LDAP unreachable, or a room without an OU), so
     * pages can say "unavailable" instead of failing.
     *
     * @return Collection<int, non-empty-string>|null
     */
    public function computerNames(Room $room): ?Collection
    {
        if (blank($room->room_dn)) {
            return null;
        }

        $dc = $this->getDomainController();

        if (! $dc) {
            return null;
        }

        try {
            /** @var list<non-empty-string> $names */
            $names = Cache::remember(
                $this->cacheKey($room),
                self::CACHE_SECONDS,
                fn (): array => $dc->getComputerNamesInOU($room->room_dn, recursive: false)
                    ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all(),
            );
        } catch (Throwable $e) {
            Log::warning("Could not read the computers in room {$room->room_name}: {$e->getMessage()}");

            return null;
        }

        return collect($names);
    }

    public function computerCount(Room $room): ?int
    {
        return $this->computerNames($room)?->count();
    }

    public function cacheKey(Room $room): string
    {
        return 'room-computers:'.md5(strtolower((string) $room->room_dn));
    }

    protected function getDomainController(): ?DomainController
    {
        return DomainController::first();
    }
}
