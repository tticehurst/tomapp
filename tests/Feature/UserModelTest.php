<?php

namespace Tests\Feature;

use App\Models\AccessLevel;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_casts_return_expected_data_types(): void
    {
        $user = User::factory()->create([
            'password' => 'password',
        ]);
        $user->email_verified_at = now();
        $user->logged_in_at = now();

        $user->save();

        $this->assertInstanceOf(\DateTime::class, $user->email_verified_at);
        $this->assertNotEquals('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertInstanceOf(\DateTime::class, $user->logged_in_at);
    }

    public function test_user_has_one_access_level(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->accessLevel()->getRelated() instanceof AccessLevel);
        $this->assertTrue($user->accessLevel->user_id === $user->id);
    }

    public function test_user_updated_by_belongs_to_user(): void
    {
        $updater = User::factory()->create();
        $user = User::factory()->create([
            'updated_by' => $updater->id,
        ]);

        $this->assertTrue($user->updatedBy()->getRelated() instanceof User);
        $this->assertTrue($user->updatedBy->id === $updater->id);
    }

    public function test_user_updated_by_has_many_users(): void
    {
        $updater = User::factory()->create();
        $user1 = User::factory()->create([
            'updated_by' => $updater->id,
        ]);
        $user2 = User::factory()->create([
            'updated_by' => $updater->id,
        ]);

        $this->assertTrue($updater->updatedUsers->count() === 2);
        $this->assertTrue($updater->updatedUsers->contains($user1));
        $this->assertTrue($updater->updatedUsers->contains($user2));
        foreach ($updater->updatedUsers as $updatedUser) {
            $this->assertTrue($updatedUser instanceof User);
        }
    }

    public function test_user_can_manage_many_rooms(): void
    {
        $user = User::factory()->create();
        $room1 = Room::factory()->create(['created_by' => $user->id]);
        $room2 = Room::factory()->create(['created_by' => $user->id]);

        $user->managedRooms()->attach([
            $room1->id => ['created_by' => $user->id],
            $room2->id => ['created_by' => $user->id],
        ]);

        $this->assertCount(2, $user->managedRooms);
        $this->assertTrue($user->managedRooms->contains($room1));
        $this->assertTrue($user->managedRooms->contains($room2));
        $user->managedRooms->each(fn ($room) => $this->assertInstanceOf(Room::class, $room));
    }
}
