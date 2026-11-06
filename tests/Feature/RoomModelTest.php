<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_room_managed_by_many_room_managers(): void
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();

        $user->managedRooms()->attach($room, ['created_by' => $user->id]);
        $this->assertDatabaseHas('room_managers', [
            'room_id' => $room->id,
            'user_id' => $user->id,
            'created_by' => $user->id,
        ]);
        $this->assertInstanceOf(BelongsToMany::class, $room->managedBy());

        $this->assertTrue($room->managedBy()->where('users.id', $user->id)->exists());
        $this->assertCount(1, $room->managedBy);

        $this->assertDatabaseHas('room_managers', [
            'room_id' => $room->id,
            'user_id' => $user->id,
        ]);
    }
}
