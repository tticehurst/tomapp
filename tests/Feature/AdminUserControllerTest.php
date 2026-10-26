<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUserControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_update_function_with_valid_entries(): void
    {
        $userAdmin = User::factory()->create()->assignRole('admin');

        $userNormal = User::factory()->create();
        $roleId = Role::where('name', 'lecturer')->first()->id;

        if ($userAdmin instanceof User && $userNormal instanceof User) {
            $this->actingAs($userAdmin)->patch(route('admin.user.roles', $userNormal), [
                'roles' => [$roleId],
            ]);

            $this->assertTrue($userNormal->hasRole('lecturer'));
        }
    }

    public function test_update_function_setting_same_values(): void
    {
        $userAdmin = User::factory()->create()->assignRole('admin');
        $userNormal = User::factory()->create();
        $startingRoleIds = $userNormal->roles->pluck('id')->toArray();

        if ($userAdmin instanceof User && $userNormal instanceof User) {
            $this->actingAs($userAdmin)->patch(route('admin.user.roles', $userNormal), [
                'roles' => [],
            ]);

            $this->assertTrue($userNormal->roles->pluck('id')->toArray() === $startingRoleIds);
        }
    }

    public function test_update_function_first_user_can_not_be_removed_as_admin(): void
    {

        $userAdmin = User::factory()->create()->assignRole('admin');

        if ($userAdmin instanceof User) {
            $this->actingAs($userAdmin)->patch(route('admin.user.roles', parameters: $userAdmin), [
                'roles' => [],
            ]);

            $this->assertTrue($userAdmin->hasRole('admin'));
        }
    }

    public function test_pagination_works_when_searching_for_users(): void
    {
        $userAdmin = User::factory()->create(['name' => 'user'])->assignRole('admin');
        User::factory()->count(10)->create(['name' => 'Another user'.fake()->unique()->numberBetween(1, 100)]);

        if ($userAdmin instanceof User) {
            $this->actingAs($userAdmin);
        }

        $response = $this->get(route('admin', ['q' => 'User']));

        $response->assertStatus(200);

        $response->assertViewHas('users', function ($users) {
            return $users->count() === 5 && $users->total() === 11;
        });
    }
}
