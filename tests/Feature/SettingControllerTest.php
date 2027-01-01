<?php

namespace Tests\Feature;

use App\Http\Controllers\SettingController;
use App\Models\SettingCategory;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, list<string>}>
     */
    public static function categoryVisibilityProvider(): array
    {
        return [
            "no category permissions" => [[], []],
            "one category permission" => [["settings:security"], ["security"]],
            "multiple category permissions" => [["settings:general", "settings:security"], ["general", "security"]]
        ];
    }

    /**
     * @param list<string> $categoryPermissions
     * @param list<string> $expectedSlugs
     */
    #[DataProvider("categoryVisibilityProvider")]
    public function test_it_only_shows_settings_that_the_user_has_permission_to_see(
        array $categoryPermissions,
        array $expectedSlugs
    ): void {
        $user = $this->userWithPermissions("access:settings", ...$categoryPermissions);

        $this->actingAs($user)
            ->get(route("settings"))
            ->assertOk()
            ->assertViewIs("settings.settings")
            ->assertViewHas(
                "categories",
                fn($categories): bool => $categories->pluck("slug")->all() === $expectedSlugs
            );
    }

    public function test_user_with_category_permission_can_view_settings(): void
    {
        $user = $this->userWithPermissions("access:settings", "settings:security");

        $this->actingAs($user)
            ->get(route("settings.category", ["category" => "security"]))
            ->assertOk()
            ->assertViewIs("settings.category")
            ->assertViewHas("category", fn(SettingCategory $category): bool => $category->slug === "security")
            ->assertViewHas("settings");
    }

    public function test_category_controller_forbids_users_without_category_permission(): void
    {
        $user = $this->userWithPermissions("access:settings");
        $request = Request::create("/settings/security");
        $request->setUserResolver(fn(): User => $user);

        try {
            app(SettingController::class)->indexCategory(
                $request,
                SettingCategory::query()->where("slug", "security")->firstOrFail()
            );
            $this->fail("A user without the category permission must be denied.");
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_user_with_category_permission_can_update_a_setting(): void
    {
        $user = $this->userWithPermissions("access:settings", "settings:general");

        $this->actingAs($user)
            ->from(route("settings.category", ["category" => "general"]))
            ->patch(route("settings.update"), ["settings" => ["default_theme" => "dark"]])
            ->assertRedirect(route("settings.category", ["category" => "general"]))
            ->assertSessionHas("success", "Settings saved.");

        $this->assertDatabaseHas("settings", [
            "key" => "default_theme",
            "value" => "dark",
            "updated_by" => $user->id
        ]);
    }

    public function test_user_cannot_update_a_setting_without_its_category_permission(): void
    {
        $user = $this->userWithPermissions("access:settings");

        $this->actingAs($user)
            ->patch(route("settings.update"), ["settings" => ["default_theme" => "dark"]])
            ->assertForbidden();

        $this->assertDatabaseHas("settings", ["key" => "default_theme", "value" => "light"]);
    }

    public function test_invalid_setting_value_is_rejected_without_saving(): void
    {
        $user = $this->userWithPermissions("access:settings", "settings:general");

        $this->actingAs($user)
            ->from(route("settings.category", ["category" => "general"]))
            ->patch(route("settings.update"), ["settings" => ["default_theme" => "unexpected"]])
            ->assertSessionHasErrors("settings.default_theme");

        $this->assertDatabaseHas("settings", ["key" => "default_theme", "value" => "light"]);
    }

    public function test_unchanged_setting_is_not_marked_as_updated(): void
    {
        $user = $this->userWithPermissions("access:settings", "settings:general");

        $this->actingAs($user)
            ->patch(route("settings.update"), [
                "settings" => ["default_theme" => "light"]
            ])
            ->assertRedirect();

        $this->assertDatabaseHas("settings", [
            "key" => "default_theme",
            "value" => "light",
            "updated_by" => null
        ]);
    }

    public function test_it_ignores_a_category_that_has_malformed_permissions(): void
    {
        $user = $this->userWithPermissions("access:settings", "settings:general");

        // for this test edit general category to have permissions set to a string instead of an array in the database
        SettingCategory::query()
            ->where("slug", "general")
            ->update(["permissions" => "settings:general"]);

        $this->actingAs($user)
            ->get(route("settings"))
            ->assertOk()
            ->assertViewIs("settings.settings")
            ->assertViewHas("categories", fn($categories): bool => $categories->pluck("slug")->all() === []);
    }

    /**
     * @param  string  ...$permissions
     */
    private function userWithPermissions(string ...$permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }
}
