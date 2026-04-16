<?php

namespace Database\Factories;

use App\Models\Log;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Log>
 */
class LogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'log_content' => fake()->sentence(),
            'action' => fake()->randomElement(['test_action_1', 'test_action_2']),
            'actor_id' => User::factory(), // This creates a user automatically
            'ldap' => fake()->boolean(),
        ];
    }
}
