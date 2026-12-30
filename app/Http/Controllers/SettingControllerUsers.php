<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class SettingControllerUsers extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        return view("settings.settings");
    }

    public function update(Request $request, User $user): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route("settings.users")->with("success", "Settings updated successfully.");
    }
}
