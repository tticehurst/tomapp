<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something tomapp did through Foghorn (an alert, a lock or a schedule), and
 * who did it. See the create_foghorn_actions_table migration.
 *
 * @property int $id
 * @property string $kind
 * @property string $foghorn_id
 * @property int|null $user_id
 * @property string|null $title
 * @property string $target_type
 * @property string $target_label
 * @property list<int>|null $room_ids
 * @property string|null $computer
 * @property Carbon|null $ends_at
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 */
#[Fillable(['kind', 'foghorn_id', 'user_id', 'title', 'target_type', 'target_label', 'room_ids', 'computer', 'ends_at', 'finished_at'])]
class FoghornAction extends Model
{
    public const ALERT = 'alert';

    public const LOCK = 'lock';

    public const SCHEDULE = 'schedule';

    protected function casts(): array
    {
        return [
            'room_ids' => 'array',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Locks still in force: not lifted from tomapp, and not yet timed out.
     *
     * @param  Builder<FoghornAction>  $query
     */
    public function scopeActiveLocks(Builder $query): void
    {
        $query->where('kind', self::LOCK)->whereNull('finished_at')->where('ends_at', '>', now());
    }

    /**
     * The actions this person may see: their own, or any for someone with
     * "alerts:all rooms" (admins).
     *
     * @param  Builder<FoghornAction>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->can('alerts:all rooms')) {
            $query->where('user_id', $user->id);
        }
    }

    /** May this person recall, unlock or change it? Whoever did it, or an admin. */
    public function canBeManagedBy(User $user): bool
    {
        return $user->can('alerts:all rooms') || $this->user_id === $user->id;
    }

    public function isActiveLock(): bool
    {
        return $this->kind === self::LOCK && $this->finished_at === null && $this->ends_at?->isFuture();
    }
}
