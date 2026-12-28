<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\SettingCategory;

class SettingControllerSecurity extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $settings = SettingCategory::where("slug", "security")->firstOrFail()->settings;
        return view("settings.category.security", compact("user", "settings"));
    }

    public function update(): RedirectResponse
    {
        // Update the security settings here
        return redirect()->route("settings.security")->with("success", "Security settings updated successfully.");
    }
}
