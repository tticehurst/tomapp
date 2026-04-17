<?php

namespace Tests\Feature;

use App\Models\Log;
use App\Models\Room;
use App\Models\User;
use Tests\TestCase;

class LogControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    private function make_user(): User
    {
        $user = User::factory()->create();
        $user->accessLevel->access_admin = 1;
        $user->accessLevel->save();

        return $user;
    }

    public function test_actions_is_populated(): void
    {
        $this->actingAs($this->make_user());
        Log::factory()->create(['action' => 'test_action_1']);
        Log::factory()->create(['action' => 'test_action_2']);

        $response = $this->get('/admin/logs');

        $response->assertStatus(200);
        $response->assertViewHas('actions', function ($actions) {
            return $actions->contains('test_action_1') && $actions->contains('test_action_2');
        });
    }

    public function test_logs_are_paginated(): void
    {
        $this->actingAs($this->make_user());
        Log::factory()->count(15)->create();

        $response = $this->get('/admin/logs');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) {
            return $logs->count() === 10; // Default pagination is 10
        });
    }

    public function test_search_function_works(): void
    {
        $this->actingAs($this->make_user());
        Log::factory()->create(['log_content' => 'Unique log content for testing']);
        Log::factory()->create(['action' => 'unique_action_for_testing']);

        $response = $this->get('/admin/logs?q=unique');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) {
            return $logs->count() === 2;
        });
    }

    public function test_action_filter_works(): void
    {
        $this->actingAs($this->make_user());
        Log::factory()->create(['action' => 'filter_test_action']);
        Log::factory()->create(['action' => 'other_action']);

        $response = $this->get('/admin/logs?action=filter_test_action');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) {
            return $logs->count() === 1 && $logs->first()->action === 'filter_test_action';
        });
    }

    public function test_search_with_action_filter(): void
    {
        $this->actingAs($this->make_user());

        $match = Log::factory()->create([
            'action' => 'expected_action',
            'log_content' => 'FindMeNow',
        ]);

        Log::factory()->create([
            'action' => 'wrong_action',
            'log_content' => 'FindMeNow',
        ]);

        Log::factory()->create([
            'action' => 'expected_action',
            'log_content' => 'HideMePlease',
        ]);

        $response = $this->get('/admin/logs?q=FindMeNow&action=expected_action');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) use ($match) {
            return $logs->total() === 1 && $logs->first()->id === $match->id;
        });
    }

    public function test_target_user_id_belongs_to_user(): void
    {
        $this->actingAs($this->make_user());
        $user = User::factory()->create();
        $log = Log::factory()->create(['target_user_id' => $user->id]);

        $response = $this->get('/admin/logs');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) use ($log, $user) {
            $foundLog = $logs->firstWhere('id', $log->id);
            $foundLog->load('targetUser');

            return $foundLog && $foundLog->targetUser && $foundLog->targetUser->id === $user->id;
        });
    }

    public function test_target_room_id_belongs_to_room(): void
    {
        $user = $this->make_user();
        $this->actingAs($user);

        $room = Room::factory()->create(['created_by' => $user->id]);
        $log = Log::factory()->create(['target_room_id' => $room->id]);

        $response = $this->get('/admin/logs');

        $response->assertStatus(200);
        $response->assertViewHas('logs', function ($logs) use ($log, $room) {
            $foundLog = $logs->firstWhere('id', $log->id);
            $foundLog->load('room');

            return $foundLog && $foundLog->room && $foundLog->room->id === $room->id;
        });
    }
}
