<?php

namespace Database\Factories;

use App\Models\DomainController;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DomainController>
 */
class DomainControllerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'domain_name' => fake()->domainName(),
            'ip_address' => fake()->ipv4(),
            'username' => fake()->userName(),
            'password' => fake()->password(),
            'port' => fake()->numberBetween(1, 65535),
            'use_tls' => fake()->boolean(),
            'use_starttls' => fake()->boolean(),
            'skip_certificate_verification' => fake()->boolean(),
        ];
    }
}
