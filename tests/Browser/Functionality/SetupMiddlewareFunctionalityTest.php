<?php

namespace Tests\Browser;

use App\Models\Meta;
use Illuminate\Support\Facades\Cache;

describe('guest user', function () {
    it('redirects guests from the home page to the setup page when setup is not complete', function () {
        Meta::set('setup_complete', 0);
        Cache::forget('setup_complete');

        visit('/')
            ->assertRoute('setup')
            ->assertSee('Welcome to tomapp!')
            ->assertNoJavaScriptErrors();
    });

    it('redirects guests from the home page to the login page when setup is complete', function () {
        Meta::set('setup_complete', 1);

        visit('/')
            ->assertRoute('login')
            ->assertSee('Sign in')
            ->assertNoJavaScriptErrors();
    });

    it('redirects guests from the setup page to the home page when setup is complete which then redirects to login', function () {
        Meta::set('setup_complete', 1);

        visit('/setup')
            ->assertRoute('login')
            ->assertSee('Sign in')
            ->assertNoJavaScriptErrors();
    });

});
