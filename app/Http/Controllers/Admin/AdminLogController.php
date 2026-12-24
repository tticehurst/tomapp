<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLogController extends Controller
{
    public function index(Request $request): View
    {
        $actions = Log::distinct()->orderBy("action")->pluck("action");
        $query = Log::with("actor")->latest();

        if ($q = $request->query("q")) {
            // Keep the search alternatives grouped so a selected action still constrains every matching field.
            $query->where(function ($builder) use ($q) {
                $builder
                    ->where("log_content", "LIKE", "%{$q}%")
                    ->orWhere("action", "LIKE", "%{$q}%")
                    ->orWhere("id", "LIKE", "%{$q}%")
                    ->orWhere("target_room_id", "LIKE", "%{$q}%")
                    ->orWhere("target_user_id", "LIKE", "%{$q}%")
                    ->orWhereHas("actor", fn($b) => $b->where("name", "LIKE", "%{$q}%"));
            });
        }

        if ($action = $request->query("action")) {
            $query->where("action", $action);
        }

        // Preserve the search and action filters when the user moves between pages.
        $logs = $query->paginate(10)->withQueryString();

        return view("admin.logs.logs", compact("logs", "actions"));
    }
}
