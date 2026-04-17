<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainControllerModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_casts_return_expected_data_types(): void
    {
        $dc = DomainController::factory()->create(['password' => 'abcd']);

        $this->assertIsBool($dc->use_ssl);
        $this->assertIsBool($dc->use_tls);

        $this->assertSame('abcd', $dc->password);
    }

    public function test_updated_by_relation_is_a_user(): void
    {
        $user = User::factory()->create();
        $dc = DomainController::factory()->create();

        $dc->updated_by = $user->id;
        $dc->save();

        $this->assertNotNull($dc->updatedBy);
        $this->assertEquals($user->id, $dc->updatedBy()->first()->id);
    }
}
