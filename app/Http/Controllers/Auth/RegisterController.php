<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse;

class RegisterController extends Controller
{
    public function index(): View
    {
        return view("auth.register");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            "name" => ["required", "string", "max:255"],
            "email" => [
                // DNS validation is skipped outside production so local/test domains remain usable.
                "required",
                "email:rfc,strict,filter_unicode" . (App()->isProduction() ? ",dns" : ""),
                "max:255",
                "unique:users"
            ],
            "password" => ["required", "string", "min:8", "confirmed"]
        ]);

        $newUser = User::create([
            "name" => $validated["name"],
            "email" => $validated["email"],
            "password" => Hash::make($validated["password"])
        ]);

        LoggerService::register($newUser, Auth::user());

        return redirect()->route("welcome")->with("success", "Account created!");
    }
}
