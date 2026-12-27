<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_role_always_defaults_to_user(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'username' => 'new_viewer',
            'name'     => 'New Viewer',
            'email'    => 'viewer@flipplay.id',
            'password' => 'secret123',
            'plan'     => 'Free',
            'role'     => 'creator', // Must be ignored by server
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'username', 'name', 'email', 'role', 'plan'],
            ])
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.username', 'new_viewer');

        $this->assertDatabaseHas('users', [
            'email' => 'viewer@flipplay.id',
            'role'  => 'user',
        ]);
    }

    public function test_register_fails_with_invalid_or_duplicate_data(): void
    {
        User::factory()->create([
            'username' => 'taken_user',
            'email'    => 'taken@flipplay.id',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'username' => 'taken_user',
            'name'     => '',
            'email'    => 'taken@flipplay.id',
            'password' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'name', 'email', 'password']);
    }

    public function test_user_can_login_and_receive_jwt_token(): void
    {
        User::factory()->create([
            'username' => 'aldi_fp',
            'email'    => 'aldi@flipplay.id',
            'password' => 'password123',
            'role'     => 'user',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'aldi@flipplay.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'username', 'email', 'role'],
            ])
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('user.role', 'user');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'aldi@flipplay.id',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'aldi@flipplay.id',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_authenticated_user_can_access_me_endpoint(): void
    {
        User::factory()->create([
            'username' => 'creator_fp',
            'email'    => 'creator@flipplay.id',
            'password' => 'password123',
            'role'     => 'creator',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email'    => 'creator@flipplay.id',
            'password' => 'password123',
        ]);

        $token = $login->json('access_token');

        $response = $this->withToken($token)->getJson('/api/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('user.email', 'creator@flipplay.id')
            ->assertJsonPath('user.role', 'creator');
    }

    public function test_protected_routes_reject_requests_without_token(): void
    {
        $this->get('/api/auth/me')->assertStatus(401);
        $this->post('/api/auth/logout')->assertStatus(401);
        $this->get('/api/users')->assertStatus(401);
        $this->get('/api/creator-studio/media')->assertStatus(401);
    }

    public function test_logout_invalidates_token_so_it_cannot_be_reused(): void
    {
        User::factory()->create([
            'email'    => 'aldi@flipplay.id',
            'password' => 'password123',
            'role'     => 'user',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email'    => 'aldi@flipplay.id',
            'password' => 'password123',
        ]);

        $token = $login->json('access_token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logout berhasil, token telah dinonaktifkan.');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }
}
