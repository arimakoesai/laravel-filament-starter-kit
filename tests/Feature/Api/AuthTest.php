<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private string $apiPrefix = 'api/auth';

    public function test_register_new_user(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/register", [
            'name' => 'Test User',
            'email' => 'user@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'user' => [
                    'name' => 'Test User',
                    'email' => 'user@gmail.com',
                ],
            ])
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'refresh_expires_in',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'user@gmail.com',
            'is_active' => true,
        ]);
    }

    public function test_register_validation_requires_name(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/register", [
            'email' => 'user@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['name'],
            ]);
    }

    public function test_register_validation_requires_email(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/register", [
            'name' => 'Test User',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['email'],
            ]);
    }

    public function test_register_validation_requires_valid_email(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/register", [
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['email'],
            ]);
    }

    public function test_register_validation_requires_password(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/register", [
            'name' => 'Test User',
            'email' => 'user@gmail.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['password'],
            ]);
    }

    public function test_register_validation_requires_password_confirmation(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/register", [
            'name' => 'Test User',
            'email' => 'user@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['password'],
            ]);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'user@gmail.com']);

        $response = $this->postJson("{$this->apiPrefix}/register", [
            'name' => 'Test User',
            'email' => 'user@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422);
    }

    public function test_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'user@gmail.com',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $response = $this->postJson("{$this->apiPrefix}/login", [
            'email' => 'user@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'email' => 'user@gmail.com',
                ],
            ])
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'refresh_expires_in',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_login_fails_with_invalid_email(): void
    {
        User::factory()->create([
            'email' => 'user@gmail.com',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $response = $this->postJson("{$this->apiPrefix}/login", [
            'email' => 'nonexistent@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Invalid credentials.',
            ]);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'user@gmail.com',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $response = $this->postJson("{$this->apiPrefix}/login", [
            'email' => 'user@gmail.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Invalid credentials.',
            ]);
    }

    public function test_login_fails_with_inactive_account(): void
    {
        User::factory()->create([
            'email' => 'user@gmail.com',
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        $response = $this->postJson("{$this->apiPrefix}/login", [
            'email' => 'user@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Account disabled.',
            ]);
    }

    public function test_login_validation_requires_email(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/login", [
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['email'],
            ]);
    }

    public function test_login_validation_requires_password(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/login", [
            'email' => 'user@gmail.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['password'],
            ]);
    }

    public function test_get_authenticated_user(): void
    {
        $user = User::factory()->create([
            'email' => 'user@gmail.com',
            'is_active' => true,
        ]);

        $token = JWTAuth::fromUser($user);

        $response = $this->withToken($token)->getJson("{$this->apiPrefix}/me");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'email' => 'user@gmail.com',
            ])
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'is_active',
                'created_at',
                'updated_at',
            ]);
    }

    public function test_get_authenticated_user_fails_without_token(): void
    {
        $response = $this->getJson("{$this->apiPrefix}/me");

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_logout_successfully(): void
    {
        $user = User::factory()->create([
            'email' => 'user@gmail.com',
            'is_active' => true,
        ]);

        $token = JWTAuth::fromUser($user);

        $response = $this->withToken($token)->postJson("{$this->apiPrefix}/logout");

        $response->assertStatus(204);
    }

    public function test_logout_fails_without_token(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/logout");

        $response->assertStatus(401);
    }

    public function test_refresh_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@gmail.com',
            'is_active' => true,
        ]);

        $token = JWTAuth::fromUser($user);

        $response = $this->withToken($token)->postJson("{$this->apiPrefix}/refresh");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'refresh_expires_in',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_refresh_token_fails_without_token(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/refresh");

        $response->assertStatus(401);
    }

    public function test_auth_endpoints_are_rate_limited(): void
    {
        $response = $this->postJson("{$this->apiPrefix}/login", [
            'email' => 'user@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertHeader('X-RateLimit-Remaining');
    }
}
