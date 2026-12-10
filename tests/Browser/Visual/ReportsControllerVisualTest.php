<?php

use App\Models\User;
use Illuminate\Support\Facades\Config;

describe('visual regression tests - reports', function () {
    it('shows every available report and its generate action to an admin', function () {
        $admin = User::factory()->create([
            'name' => 'Reports Visual Admin',
            'email' => 'reports.visual.admin@example.com',
        ]);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        visit('/reports')
            ->assertSee('Available Reports')
            ->assertSee('User report')
            ->assertSee('Room report')
            ->assertSee('Demo report')
            ->assertSee('My students report')
            ->assertSee('My rooms report')
            ->assertPresent('form[action*="/reports/demo"]')
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it('shows the empty state when the user has no report permissions', function () {
        Config::set('reports', [
            'restricted' => [
                'name' => 'Restricted report',
                'description' => 'Only admins can see this report.',
                'roles' => ['admin'],
            ],
        ]);

        $user = User::factory()->create([
            'name' => 'Reports Visual User',
            'email' => 'reports.visual.user@example.com',
        ]);
        $user->givePermissionTo('access reports');
        $this->actingAs($user);

        visit('/reports')
            ->assertSee("You don't have access to any reports.")
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it('keeps the report list readable at mobile width', function () {
        $admin = User::factory()->create([
            'name' => 'Reports Mobile Admin',
            'email' => 'reports.mobile.admin@example.com',
        ]);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        visit('/reports')
            ->resize(375, 812)
            ->assertSee('Available Reports')
            ->assertSee('PDF')
            ->assertSee('CSV')
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });
});
