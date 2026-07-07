<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_visiting_usuarios(): void
    {
        $response = $this->get('/usuarios');

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_user_gets_a_real_403_on_usuarios(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/usuarios');

        $response->assertForbidden();
    }

    public function test_admin_user_can_access_usuarios(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/usuarios');

        $response->assertOk();
    }
}
