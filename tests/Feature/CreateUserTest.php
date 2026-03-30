<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_get_sign_up_page(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_post_sign_up_page_correct_information(): void
    {
        $data = [
            'name' => 'First Last',
            'email' => 'first.last@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $response = $this->post('/register', $data);
        $response->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'email' => 'first.last@example.com',
        ]);
    }

    public function test_post_sign_up_page_no_email(): void
    {
        $data = [
            'name' => 'First Last',
            'email' => '',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $response = $this->post('/register', $data);
        $response->assertSessionHasErrors(['email']);
    }

    public function test_post_sign_up_page_no_name(): void
    {
        $data = [
            'name' => '',
            'email' => 'first.last@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $response = $this->post('/register', $data);
        $response->assertSessionHasErrors(['name']);
    }

    public function test_post_sign_up_page_no_password(): void
    {
        $data = [
            'name' => 'First Last',
            'email' => 'first.last@example.com',
            'password' => '',
            'password_confirmation' => '',
        ];

        $response = $this->post('/register', $data);
        $response->assertSessionHasErrors(['password']);
    }

    public function test_post_sign_up_page_password_confirm_wrong(): void
    {
        $data = [
            'name' => 'First Last',
            'email' => 'first.last@example.com',
            'password' => 'password',
            'password_confirmation' => 'different_password',
        ];

        $response = $this->post('/register', $data);
        $response->assertSessionHasErrors(['password']);
    }
}
