<?php

use App\Models\User;
use Illuminate\Support\Str;
use Pest\Browser\Api\Webpage;

// Dusk's `@name` selectors were dusk="name" attributes, so target them directly.
function dusk(string $name): string
{
    return "[dusk=\"{$name}\"]";
}

function loginAs(User $user): Webpage
{
    return visit('/')
        ->click(dusk('login-navbar'))
        ->assertPathIs('/login')
        ->type('[name="email"]', $user->email)
        ->type('[name="password"]', 'password')
        ->click(dusk('login-submit'));
}

it('logs in with a factory user', function () {
    $user = User::factory()->create();

    loginAs($user)->assertPathIs('/');
});

it('rejects invalid credentials', function () {
    visit('/')
        ->click(dusk('login-navbar'))
        ->assertPathIs('/login')
        ->type('[name="email"]', 'invalid@example.com')
        ->type('[name="password"]', 'invalidpassword')
        ->click(dusk('login-submit'))
        ->assertPathIs('/login')
        ->assertSee('These credentials do not match our records.');
});

it('shows the first name in the navbar after login', function () {
    $user = User::factory()->create();

    loginAs($user)
        ->assertPathIs('/')
        ->assertSeeIn(dusk('username-navbar'), Str::before($user->name, ' '));
});

it('logs out', function () {
    $user = User::factory()->create();

    loginAs($user)
        ->assertPathIs('/')
        ->click(dusk('logout-navbar'))
        ->assertPresent(dusk('login-navbar'));
});
