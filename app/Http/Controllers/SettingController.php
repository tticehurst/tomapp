<?php

namespace App\Http\Controllers;

use App\Models\DomainController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\SettingCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
class SettingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();
        /** @var Collection<int, SettingCategory> $categories */
        $categories = SettingCategory::query()
            ->orderBy("sort_order")
            ->get()
            ->filter(static function (mixed $category) use ($user): bool {
                if (!($category instanceof SettingCategory)) {
                    return false;
                }

                $permissions = $category->permissions;

                if (!\is_array($permissions)) {
                    return false;
                }

                return collect($permissions)->contains(
                    static fn(mixed $permission): bool => \is_string($permission) &&
                        ($user?->hasPermissionTo($permission, "web") ?? false)
                );
            })
            ->values();

        return view("settings.settings", compact("categories", "user"));
    }

    /**
     * Display the specified resource.
     */

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
