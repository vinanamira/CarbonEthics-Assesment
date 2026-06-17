<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'user@example.test',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'user@example.test',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                    'token_type',
                ],
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email'    => 'user@example.test',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'user@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonStructure(['message'])
            ->assertJsonMissing(['data']);
    }

    public function test_login_validation_errors(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['email', 'password']])
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonPath('errors.email', 'Email wajib diisi.')
            ->assertJsonPath('errors.password', 'Password wajib diisi.');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');

        $response->assertOk()->assertJsonStructure(['data']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_without_token_returns_401(): void
    {
        $this->postJson('/api/logout')
            ->assertStatus(401)
            ->assertJsonStructure(['message']);
    }
}
