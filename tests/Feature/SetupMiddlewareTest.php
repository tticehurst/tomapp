<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SetupMiddlewareTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_redirects_to_setup_when_not_complete(): void
    {
        Cache::put('setup_complete', 0);

        $this->get('/')->assertRedirectToRoute('setup');
    }

    public function test_does_not_redirect_when_setup_complete(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_does_not_allow_going_to_setup_when_already_complete(): void
    {
        $this->get(route('setup'))->assertRedirectToRoute('welcome');
    }
}
