<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagerModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_room_manager_belongs_to_room(): void
    {
        $user = User::factory()->create();
        $room = Room::factory()->create([
            'created_by' => $user->id,
        ]);
        $roomManager = RoomManager::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $this->assertInstanceOf(Room::class, $roomManager->room);
        $this->assertEquals($room->id, $roomManager->room->id);
    }

    public function test_room_manager_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $room = Room::factory()->create([
            'created_by' => $user->id,
        ]);
        $roomManager = RoomManager::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $this->assertInstanceOf(User::class, $roomManager->user);
        $this->assertEquals($user->id, $roomManager->user->id);
    }
}
