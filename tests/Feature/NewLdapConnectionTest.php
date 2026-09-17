<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Services\NewLdapConnection;
use Tests\TestCase;

class NewLdapConnectionTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_attempt_to_make_domain_controller_connection_fails_when_no_dc_in_db(): void
    {
        DomainController::truncate(); // Ensure the table is empty

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('No Domain Controller found in the database.');
        NewLdapConnection::connect();

    }
}
