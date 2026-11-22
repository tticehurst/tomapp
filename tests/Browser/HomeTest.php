<?php

namespace Tests\Browser;

it('loads the home page and gets redirected to login', function () {
    visit('/')
        ->assertPathIs('/login')
        ->assertSee('Sign in')
        ->assertNoJavascriptErrors();
});
