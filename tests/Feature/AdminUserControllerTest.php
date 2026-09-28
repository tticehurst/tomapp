<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_update_function_with_valid_entries(): void
    {
        $userAdmin = User::factory()->create();
        $userAdmin->accessLevel->access_admin = 1;
        $userAdmin->accessLevel->save();

        $userNormal = User::factory()->create();

        if ($userAdmin instanceof User && $userNormal instanceof User) {
            $this->actingAs($userAdmin)->patch(route('admin.user.permissions', $userNormal), [
                'access_admin' => 0,
                'access_tickets' => 1,
                'access_inventory' => 1,
            ]);

            $this->assertDatabaseHas('access_levels', [
                'user_id' => $userNormal->id,
                'access_admin' => 0,
                'access_tickets' => 1,
                'access_inventory' => 1,
            ]);
        }
    }

    public function test_update_function_setting_same_values(): void
    {
        $userAdmin = User::factory()->create();
        $userAdmin->accessLevel->access_admin = 1;
        $userAdmin->accessLevel->save();

        $userNormal = User::factory()->create();
        $userNormal->accessLevel->access_admin = 0;
        $userNormal->accessLevel->access_tickets = 0;
        $userNormal->accessLevel->access_inventory = 0;
        $userNormal->accessLevel->save();

        if ($userAdmin instanceof User && $userNormal instanceof User) {
            $this->actingAs($userAdmin)->patch(route('admin.user.permissions', $userNormal), [
                'access_admin' => 0,
                'access_tickets' => 0,
                'access_inventory' => 0,
            ]);

            $this->assertDatabaseHas('access_levels', [
                'user_id' => $userNormal->id,
                'access_admin' => 0,
                'access_tickets' => 0,
                'access_inventory' => 0,
            ]);
        }
    }

    public function test_update_function_first_user_can_not_be_removed_as_admin(): void
    {

        $userAdmin = User::factory()->create();
        $userAdmin->accessLevel->access_admin = 1;
        $userAdmin->accessLevel->save();

        if ($userAdmin instanceof User) {
            $this->actingAs($userAdmin)->patch(route('admin.user.permissions', $userAdmin), [
                'access_admin' => 0,
                'access_tickets' => 1,
                'access_inventory' => 1,
            ]);

            $this->assertDatabaseHas('access_levels', [
                'user_id' => $userAdmin->id,
                'access_admin' => 1,
                'access_tickets' => 1,
                'access_inventory' => 1,
            ]);
        }
    }

    public function test_pagination_works_when_searching_for_users(): void
    {
        $userAdmin = User::factory()->create(['name' => 'user']);
        $userAdmin->accessLevel->access_admin = 1;
        $userAdmin->accessLevel->save();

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
