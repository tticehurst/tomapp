<?php

namespace Tests\Feature;

use App\Models\Log;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_actual_ip_address_added_to_log_when_x_forwarded_for_is_present(): void
    {
        $password = fake()->unique()->password();
        $user = User::factory()->create([
            'password' => $password,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
            'auth_type' => 'local',
        ],
            [
                'X-Forwarded-For' => '192.168.1.1',
            ]);

        $response->assertRedirectToRoute('welcome');
        $response->assertSessionHas('success');
        $this->assertAuthenticatedAs($user);

        $log = Log::latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals('127.0.0.1', $log->ip_address);
    }
}
