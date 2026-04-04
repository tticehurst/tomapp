<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AuthTest extends DuskTestCase
{
    /**
     * A Dusk test example.
     */
    use DatabaseTruncation;

    private function createUser(): User
    {
        return User::factory()->create([
            'name' => 'First Last',
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_login_with_factory_user(): void
    {
        $user = $this->createUser();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/')
                ->clickAndWaitForReload('@login-navbar')
                ->assertRouteIs('login')
                ->type('email', $user->email)
                ->type('password', 'password')
                ->press('@login-submit')
                ->waitForRoute('welcome', [], 10)
                ->assertRouteIs('welcome');
        });
    }

    public function test_login_with_invalid_credentials(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->clickAndWaitForReload('@login-navbar')
                ->assertRouteIs('login')
                ->type('email', 'invalid@example.com')
                ->type('password', 'invalidpassword')
                ->press('@login-submit')
                ->assertRouteIs('login')
                ->assertSee('These credentials do not match our records.');

        });
    }

    public function test_login_with_valid_credentials_can_see_name_in_navbar(): void
    {
        $user = $this->createUser();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/')
                ->clickAndWaitForReload('@login-navbar')
                ->assertRouteIs('login')
                ->type('email', $user->email)
                ->type('password', 'password')
                ->press('@login-submit')
                ->waitForRoute('welcome', [], 10)
                ->assertRouteIs('welcome')
                ->assertSeeIn('@username-navbar', Str::before($user->name, ' '));
        });
    }

    public function test_logout(): void
    {
        $user = $this->createUser();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/')
                ->clickAndWaitForReload('@login-navbar')
                ->assertRouteIs('login')
                ->type('email', $user->email)
                ->type('password', 'password')
                ->press('@login-submit')
                ->waitForRoute('welcome', [], 10)
                ->assertRouteIs('welcome');

            $browser->press('@logout-navbar')
                ->waitForRoute('welcome', [], 10)
                ->assertRouteIs('welcome')
                ->assertGuest();
        });
    }

    public function test_signup_with_valid_data(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->clickAndWaitForReload('@register-navbar')
                ->assertRouteIs('register')
                ->type('name', 'First Last')
                ->type('email', 'First.Last@example.com')
                ->type('password', 'password')
                ->type('password_confirmation', 'password')
                ->press('@register-submit')
                ->waitForRoute('welcome', [], 10)
                ->assertRouteIs('welcome');
        });
    }
}
