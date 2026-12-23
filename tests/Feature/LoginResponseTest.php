<?php

namespace Tests\Feature;

use App\Http\Responses\LoginResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use LogicException;
use Request;
use Tests\TestCase;

class LoginResponseTest extends TestCase
{
    public function test_it_redirects_after_login_and_records_login_activity(): void
    {
        $user = User::factory()->create([
            "name" => "Test User"
        ]);

        $request = Request::create("/login", "POST");
        $request->setUserResolver(fn() => $user);

        $response = new LoginResponse()->toResponse($request);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(url("/"), $response->getTargetUrl());
        $this->assertSame("Welcome back Test User!", session("success"));
        $this->assertNotNull($user->fresh()->logged_in_at);
        $this->assertDatabaseHas("logs", [
            "actor_id" => $user->id,
            "action" => "login"
        ]);
    }

    public function test_it_returns_no_content_for_json_requests(): void
    {
        $user = User::factory()->create();

        $request = Request::create(
            "/login/two-factor",
            "POST",
            [],
            [],
            [],
            [
                "HTTP_ACCEPT" => "application/json"
            ]
        );

        $request->setUserResolver(fn() => $user);

        $response = new LoginResponse()->toResponse($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(204, $response->getStatusCode());
    }

    public function test_it_throws_when_login_completes_without_an_authenticated_user(): void
    {
        $request = Request::create("/login", "POST");
        $request->setUserResolver(fn() => null);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("Login completed without an authenticated user.");

        new LoginResponse()->toResponse($request);
    }

    public function test_fortify_login_contracts_share_the_generic_response(): void
    {
        $response = $this->app->make(LoginResponseContract::class);

        $this->assertInstanceOf(LoginResponse::class, $response);
        $this->assertInstanceOf(LoginResponse::class, $this->app->make(TwoFactorLoginResponseContract::class));
    }
}
