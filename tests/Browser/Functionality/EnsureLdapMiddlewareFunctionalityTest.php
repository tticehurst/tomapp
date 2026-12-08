<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

describe('ensure ldap middleware', function () {
    beforeEach(function () {
        Route::middleware(['web', 'auth', 'ldap'])->get('/_test/ldap-only', fn () => 'LDAP only');
    });

    it('lets LDAP users through', function () {
        $this->actingAs(User::factory()->create(['ldap' => true]))
            ->get('/_test/ldap-only')
            ->assertOk()
            ->assertSee('LDAP only');
    });

    it('refuses local users', function () {
        $this->actingAs(User::factory()->create(['ldap' => false]))
            ->get('/_test/ldap-only')
            ->assertForbidden();
    });
});
