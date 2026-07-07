<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['name' => 'Ana Martínez', 'status' => 'activo']);

        $response = $this->post('/login', [
            'username' => 'Ana Martínez',
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_username_field_is_case_insensitive_and_trims_whitespace(): void
    {
        $user = User::factory()->create(['name' => 'Ana Martínez', 'status' => 'activo']);

        $response = $this->post('/login', [
            'username' => '  ANA MARTÍNEZ  ',
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'username' => $user->name,
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_fails_with_generic_error_when_username_does_not_match_email_owner(): void
    {
        $user = User::factory()->create(['name' => 'Ana Martínez', 'status' => 'activo']);

        $response = $this->from('/login')->post('/login', [
            'username' => 'Nombre Que No Es',
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertSame(
            'Estas credenciales no coinciden con nuestros registros.',
            session('errors')->first('email')
        );
    }

    public function test_inactive_user_cannot_login_and_sees_clear_message(): void
    {
        $user = User::factory()->create(['name' => 'Ana Martínez', 'status' => 'inactivo']);

        $response = $this->from('/login')->post('/login', [
            'username' => 'Ana Martínez',
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('inactiva', session('errors')->first('email'));
    }

    public function test_suspended_user_cannot_login_and_sees_clear_message(): void
    {
        $user = User::factory()->create(['name' => 'Ana Martínez', 'status' => 'suspendido']);

        $response = $this->from('/login')->post('/login', [
            'username' => 'Ana Martínez',
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('suspendida', session('errors')->first('email'));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_register_route_does_not_exist(): void
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register', [])->assertStatus(404);
    }
}
