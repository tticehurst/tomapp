<?php

namespace App\Http\Controllers;

use App\Models\FoghornAction;
use App\Services\Foghorn\FoghornAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Screen locks in force, and lifting them. */
class LockController extends Controller
{
    public function __construct(private readonly FoghornAlertService $foghorn) {}

    /** Locks in force that this person may lift. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $locks = FoghornAction::activeLocks()
            ->with('user:id,name')
            ->orderBy('ends_at')
            ->get()
            ->filter(fn (FoghornAction $lock): bool => $this->foghorn->canUnlock($user, $lock))
            ->values();

        return view('alerts.locks', ['locks' => $locks]);
    }

    public function unlock(Request $request, FoghornAction $action): RedirectResponse
    {
        abort_unless($action->kind === FoghornAction::LOCK, 404);
        abort_unless($this->foghorn->canUnlock($request->user(), $action), 403);

        if (! $action->isActiveLock()) {
            return back()->with('success', "The lock on {$action->target_label} had already ended.");
        }

        $this->foghorn->unlock($request->user(), $action);

        return back()->with('success', "Screens of {$action->target_label} unlocked.");
    }
}
