<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    /* ─── Registrasi ─────────────────────────────────────────────────────── */

    public function test_register_creates_user_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => ['id', 'name', 'email', 'role'],
                'token',
                'token_type',
            ],
        ]);
        $response->assertJsonPath('data.user.role', 'user');
        $response->assertJsonPath('data.token_type', 'Bearer');
        $response->assertJsonMissingPath('data.user.password');
        $response->assertJsonMissingPath('data.user.remember_token');

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'role' => 'user',
        ]);

        // Password tersimpan ter-hash, bukan plaintext.
        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotEquals('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_register_never_assigns_admin_role(): void
    {
        // Coba kirim field role:admin — harus diabaikan.
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'hacker@example.com',
            'role' => 'user',
        ]);
    }

    public function test_register_duplicate_email_rejected(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Dup',
            'email' => 'dup@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_register_validation_failed(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'message',
            'errors' => ['name', 'email', 'password'],
        ]);
    }

    /* ─── Login ──────────────────────────────────────────────────────────── */

    public function test_login_with_valid_credentials_returns_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'user' => ['id', 'name', 'email', 'role'],
                'token',
                'token_type',
            ],
        ]);
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
        $response->assertJsonPath('success', false);
    }

    /* ─── Profile (GET /api/user) ────────────────────────────────────────── */

    public function test_user_profile_requires_authentication(): void
    {
        $response = $this->getJson('/api/user');
        $response->assertStatus(401);
    }

    public function test_user_profile_with_valid_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user');

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $user->id);
        $response->assertJsonPath('data.email', $user->email);
        $response->assertJsonMissingPath('data.password');
        $response->assertJsonMissingPath('data.remember_token');
    }

    /* ─── Logout ─────────────────────────────────────────────────────────── */

    public function test_logout_revokes_active_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $this->assertEquals(1, $user->tokens()->count());

        // Pakai Bearer token agar Sanctum auth flow asli jalan.
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $this->assertEquals(0, $user->fresh()->tokens()->count());

        // Bersihkan state auth guard yang di-cache antar-request.
        app('auth')->forgetGuards();

        // Token yang sudah dicabut tidak boleh dipakai lagi.
        $response2 = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user');
        $response2->assertStatus(401);
    }

    public function test_logout_requires_authentication(): void
    {
        $response = $this->postJson('/api/auth/logout');
        $response->assertStatus(401);
    }

    /* ─── Rate Limiting ──────────────────────────────────────────────────── */

    public function test_login_email_ip_rate_limited(): void
    {
        $user = User::factory()->create([
            'email' => 'rate@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Lapisan email+IP: 5 percobaan diizinkan; percobaan ke-6 harus 429.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'rate@example.com',
                'password' => 'wrongpassword',
            ])->assertStatus(401);
        }

        $response = $this->postJson('/api/auth/login', [
            'email' => 'rate@example.com',
            'password' => 'wrongpassword',
        ]);
        $response->assertStatus(429);
    }
}
