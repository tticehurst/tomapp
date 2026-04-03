<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AuthTest extends DuskTestCase
{
    /**
     * A Dusk test example.
     */
    use DatabaseTruncation;

    public function test_login_with_factory_user(): void
    {
        $user = User::factory()->create([
            'name' => 'First Last',
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')
                ->type('email', $user->email)
                ->type('password', 'password')
                ->press('login')
                ->waitForRoute('welcome', [], 10)
                ->assertRouteIs('welcome');
        });
    }
}
