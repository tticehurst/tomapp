<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\LoggerService as Logger;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request): Response
    {
        $user = $request->user();

        $a = [
            "a" => "b",
            "c" => "d"
        ];

        if (!($user instanceof User)) {
            throw new LogicException("Login completed without an authenticated user.");
        }

        $user->logged_in_at = now();
        $user->save();
        Logger::login($user);

        return $request->wantsJson()
            ? new JsonResponse("", 204)
            : redirect()
                ->intended("/")
                ->with("success", "Welcome back {$user->name}!");
    }
}
