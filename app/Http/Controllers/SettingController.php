<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingCategory;

class SettingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = SettingCategory::all();
        $user = auth()->user();
        return view("settings.settings", compact("categories", "user"));
    }

    public function settingSlug(Request $request)
    {
        $user = auth()->user();
        $slug = $request->route("slug");

        $category = SettingCategory::where("slug", $slug)->firstOrFail();

        $permissions = $category->permissions;

        if (!collect($permissions)->contains(fn($permission) => $user->hasPermissionTo($permission, "web"))) {
            abort(403);
        }
        return view("settings.category", compact("category", "user"));
    }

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
