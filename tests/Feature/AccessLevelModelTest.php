<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessLevelModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_user_has_access_level(): void
    {
        $user = User::factory()->create();

        $this->assertDatabaseHas('access_levels', [
            'user_id' => $user->id,
        ]);

        $this->assertNotNull($user->fresh()->accessLevel);
    }

    public function test_access_level_defaults_0(): void
    {
        $user = User::factory()->create();

        $this->assertEquals(0, $user->accessLevel->access_inventory);
        $this->assertEquals(0, $user->accessLevel->access_admin);
        $this->assertEquals(0, $user->accessLevel->access_tickets);
    }

    public function test_access_level_relationships(): void
    {
        $user = User::factory()->create();

        $accessLevel = $user->accessLevel;

        $this->assertNotNull($accessLevel);
        $this->assertEquals($user->id, $accessLevel->user_id);
    }

    public function test_only_one_access_level_is_created_per_user(): void
    {
        $user = User::factory()->create();
        $user->update(['name' => 'Updated Name']);
        $user->save();

        $this->assertEquals(
            1,
            $user->accessLevel()->count()
        );
    }

    public function test_access_level_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $accessLevel = $user->accessLevel;

        $this->assertTrue($accessLevel->user()->is($user));
    }
}
