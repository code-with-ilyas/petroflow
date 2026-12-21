<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_page_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('PSO');
        $response->assertSee('Petrol Pump &amp; CNG', false);
    }

    public function test_login_and_register_pages_render_successfully(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Sign In');
        $this->get('/register')->assertStatus(200)->assertSee('Create Account');
    }

    public function test_user_can_register_logout_and_login(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Test Owner',
            'email' => 'owner_test@pso-erp.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $registerResponse->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'owner_test@pso-erp.com']);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $loginResponse = $this->post('/login', [
            'email' => 'owner_test@pso-erp.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }
}
