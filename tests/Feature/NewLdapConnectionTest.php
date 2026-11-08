<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Services\NewLdapConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewLdapConnectionTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_exception_raised_when_no_dc_in_database(): void
    {
        DomainController::query()->delete();
        $this->expectException(\Exception::class);

        $this->expectExceptionMessageIsOrContains('No Domain Controller found in the database.');

        NewLdapConnection::connect();
    }
}
