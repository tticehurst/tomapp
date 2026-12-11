<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SetupMiddlewareTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_redirects_to_setup_when_not_complete(): void
    {
        Cache::put('setup_complete', 0);

        $this->get('/')->assertRedirectToRoute('login');
        $this->get(route('login'))->assertRedirectToRoute('setup');
    }

    public function test_does_not_redirect_when_setup_complete(): void
    {
        $this->get('/')->assertRedirectToRoute('login')->assertStatus(302);
    }

    public function test_does_not_allow_going_to_setup_when_already_complete(): void
    {
        $this->get(route('setup'))->assertRedirectToRoute('welcome');
    }

    public function test_does_not_allow_non_admins_to_test_ldap_after_setup(): void
    {
        Cache::put('setup_complete', 1);

        $this->postJson(route('setup.test-ldap'))->assertRedirectToRoute('welcome');
    }
}
