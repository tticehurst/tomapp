<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckPermissionFromArray;
use App\Models\Setting;
use App\Models\SettingCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SettingCategoryTest extends TestCase
{
    public function test_any_matching_permission_is_enough_when_all_is_false(): void
    {
        $category = SettingCategory::query()->where("slug", "ldap")->firstOrFail();
        $category->permissions = ["settings:ldap", "settings:users"];
        $category->save();

        $user = User::factory()->create();
        $user->givePermissionTo("settings:ldap");

        $request = Request::create("/middleware-test");
        $request->setUserResolver(fn() => $user);

        $response = app(CheckPermissionFromArray::class)->handle(
            $request,
            fn(Request $request): Response => new Response("allowed"),
            SettingCategory::class,
            "ldap",
            "false"
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame("allowed", $response->getContent());
    }

    public function test_all_permissions_are_required_by_default(): void
    {
        $category = SettingCategory::query()->where("slug", "ldap")->firstOrFail();
        $category->permissions = ["settings:ldap", "settings:users"];
        $category->save();

        $user = User::factory()->create();
        $user->givePermissionTo("settings:ldap");

        $request = Request::create("/middleware-test");
        $request->setUserResolver(fn() => $user);

        try {
            app(CheckPermissionFromArray::class)->handle(
                $request,
                fn(Request $request): Response => new Response("allowed"),
                SettingCategory::class,
                "ldap"
            );
            $this->fail("A user missing a required permission must be denied.");
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_setting_category_has_many_settings(): void
    {
        $category = SettingCategory::query()->where("slug", "ldap")->firstOrFail();

        $this->assertSame(["login_group", "rooms_ou"], $category->settings->pluck("key")->all());
    }

    public function test_setting_belongs_to_category(): void
    {
        $category = SettingCategory::query()->where("slug", "ldap")->firstOrFail();
        $setting = Setting::query()->findOrFail("login_group");

        $this->assertTrue($setting->category?->is($category) ?? false);
    }
}
