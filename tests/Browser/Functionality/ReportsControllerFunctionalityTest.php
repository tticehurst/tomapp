<?php

use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Config;

describe('reports controller functionality', function () {
    beforeEach(function () {
        $admin = User::factory()->create([
            'name' => 'Reports Controller Admin',
            'email' => 'reports.controller.admin@example.com',
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin);
    });

    it('shows only reports allowed for the signed-in lecturer', function () {
        $lecturer = User::factory()->create([
            'name' => 'Reports Lecturer',
            'email' => 'reports.lecturer@example.com',
        ]);
        $lecturer->assignRole('lecturer');

        $this->actingAs($lecturer);

        visit('/reports')
            ->assertSee('Available Reports')
            ->assertSee('Demo report')
            ->assertSee('My students report')
            ->assertSee('My rooms report')
            ->assertDontSee('User report')
            ->assertDontSee('Room report')
            ->assertNoJavaScriptErrors();
    });

    it('generates a PDF report for the current user', function () {
        Config::set('reports.demo', [
            'name' => 'Demo report',
            'description' => 'A demo report.',
            'formats' => ['pdf'],
        ]);

        $user = User::where('email', 'reports.controller.admin@example.com')->firstOrFail();

        $response = $this->post(route('reports.generate.pdf', ['report' => 'demo']));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        expect($response->getContent())->toStartWith('%PDF-');
        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => 'report_generate_success',
            'log_content' => 'User generated report: demo',
        ]);
    });

    it('generates a PDF of rooms assigned to the lecturer', function () {
        $lecturer = User::factory()->create([
            'name' => 'Reports Room Lecturer',
            'email' => 'reports.room.lecturer@example.com',
        ]);
        $lecturer->assignRole('lecturer');
        $room = Room::factory()->create();
        $lecturer->managedRooms()->attach($room->id, ['created_by' => $lecturer->id]);
        $this->actingAs($lecturer);

        $this->post(route('reports.generate.pdf', ['report' => 'my rooms']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertDatabaseHas('logs', [
            'actor_id' => $lecturer->id,
            'action' => 'report_generate_success',
            'log_content' => 'User generated report: my rooms',
        ]);
    });

    it('rejects unknown and unauthorized reports and logs the denial', function () {
        $user = User::factory()->create([
            'name' => 'Reports Restricted User',
            'email' => 'reports.restricted@example.com',
        ]);
        $user->givePermissionTo('access reports');
        $this->actingAs($user);

        $this->post(route('reports.generate.pdf', ['report' => 'unknown']))
            ->assertNotFound();

        $this->post(route('reports.generate.pdf', ['report' => 'users']))
            ->assertForbidden();

        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => 'report_generate_fail',
            'log_content' => 'User failed to generate report: users',
        ]);
    });

    it('redirects with an error for a configured report without a generator', function () {
        Config::set('reports.future report', [
            'name' => 'Future Report',
            'description' => 'A report which does not have a generator yet.',
        ]);

        $this->from(route('reports.index'))
            ->post(route('reports.generate.pdf', ['report' => 'future report']))
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors([
                'report' => 'Report not implemented yet.',
            ]);
    });
});
