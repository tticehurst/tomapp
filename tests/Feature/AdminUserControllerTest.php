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

    // TODO - same as below again
    // public function test_update_function_with_valid_entries(): void
    // {
    //     $userAdmin = User::factory()->create()->assignRole('admin');

    //     $userNormal = User::factory()->create();

    //     if ($userAdmin instanceof User && $userNormal instanceof User) {
    //         $this->actingAs($userAdmin)->patch(route('admin.user.permissions', $userNormal), [
    //             'access_admin' => 0,
    //             'access_tickets' => 1,
    //             'access_inventory' => 1,
    //         ]);

    //         $this->assertDatabaseHas('access_levels', [
    //             'user_id' => $userNormal->id,
    //             'access_admin' => 0,
    //             'access_tickets' => 1,
    //             'access_inventory' => 1,
    //         ]);
    //     }
    // }

    // TODO - same as below

    // public function test_update_function_setting_same_values(): void
    // {
    //     $userAdmin = User::factory()->create()->assignRole('admin');
    //     $userNormal = User::factory()->create();

    //     if ($userAdmin instanceof User && $userNormal instanceof User) {
    //         $this->actingAs($userAdmin)->patch(route('admin.user.permissions', $userNormal), [
    //             'access_admin' => 0,
    //             'access_tickets' => 0,
    //             'access_inventory' => 0,
    //         ]);

    //         $this->assertDatabaseHas('access_levels', [
    //             'user_id' => $userNormal->id,
    //             'access_admin' => 0,
    //             'access_tickets' => 0,
    //             'access_inventory' => 0,
    //         ]);
    //     }
    // }

    // TODO - need to fix this when i've fixed the role assignment system and done the update route

    // public function test_update_function_first_user_can_not_be_removed_as_admin(): void
    // {

    //     $userAdmin = User::factory()->create()->assignRole('admin');

    //     if ($userAdmin instanceof User) {
    //         $this->actingAs($userAdmin)->patch(route('admin.user.permissions', parameters: $userAdmin), [
    //             'access_admin' => 0,
    //             'access_tickets' => 1,
    //             'access_inventory' => 1,
    //         ]);

    //         $this->assertDatabaseHas('access_levels', [
    //             'user_id' => $userAdmin->id,
    //             'access_admin' => 1,
    //             'access_tickets' => 1,
    //             'access_inventory' => 1,
    //         ]);
    //     }
    // }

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
