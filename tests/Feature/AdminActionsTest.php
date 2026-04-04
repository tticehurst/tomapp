<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminActionsTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $user = User::factory()->create([
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);

        $user->accessLevel->access_admin = 1;
        $user->accessLevel->save();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        return $user;
    }

    public function test_login_with_admin_access(): void
    {
        $user = $this->loginAsAdmin();
        $this->assertTrue($user->accessLevel->access_admin === 1);
        $this->assertAuthenticated();
    }

    public function test_admin_can_delete_user(): void
    {
        $this->loginAsAdmin();
        $this->assertAuthenticated();

        $userToDelete = User::factory()->create([
            'email' => 'to.delete@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->delete(route('admin.user.destroy', $userToDelete->id));
        $response->assertRedirectToRoute('admin');
        $response->assertSessionHas('success', 'User deleted successfully. ('.$userToDelete->name.')');
    }

    public function test_admin_cannot_delete_self(): void
    {
        $adminUser = $this->loginAsAdmin();
        $this->assertAuthenticated();

        $response = $this->delete(route('admin.user.destroy', $adminUser->id));
        $response->assertRedirectBackWithErrors(['error' => 'You cannot delete your own account.']);
    }
}
