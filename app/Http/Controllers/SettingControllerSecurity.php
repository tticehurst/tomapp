<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SettingControllerSecurity extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view("settings.category.security");
    }
}
