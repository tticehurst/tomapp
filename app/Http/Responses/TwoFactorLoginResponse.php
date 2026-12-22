<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Services\LoggerService as Logger;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use LogicException;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Two-factor login completed without an authenticated user.');
        }

        $user->logged_in_at = now();
        $user->save();
        Logger::login($user);

        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->intended('/')->with('success', "Welcome back {$user->name}!");
    }
}
