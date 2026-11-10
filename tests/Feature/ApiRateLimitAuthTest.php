<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Test untuk lapisan rate limiting auth (baru):
 *  - login IP global limit (auth-ip, 10/mnt per IP)
 *  - ganti email tidak bisa hindari IP limit
 *  - register rate limit (auth-ip, 10/mnt per IP)
 *
 * File baru — test existing tidak diubah.
 */
class ApiRateLimitAuthTest extends TestCase
{
    use RefreshDatabase;

    /* ─── Login IP global limit ─────────────────────────────────────────── */

    public function test_login_ip_global_limit_after_10_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'ipuser@example.com',
            'password' => Hash::make('password123'),
        ]);

        // IP yang sama, email beragam (agar tidak kena email+IP 5/mnt lebih dulu).
        $emails = [
            'a1@example.com',
            'a2@example.com',
            'a3@example.com',
            'a4@example.com',
            'a5@example.com',
            'a6@example.com',
            'a7@example.com',
            'a8@example.com',
            'a9@example.com',
            'a10@example.com',
            'a11@example.com',
            'a12@example.com',
        ];

        // 10 percobaan diizinkan per IP.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => $emails[$i],
                'password' => 'wrongpassword',
            ])->assertStatus(401);
        }

        // Percobaan ke-11 harus 429 (IP global limiter).
        $this->postJson('/api/auth/login', [
            'email' => $emails[10],
            'password' => 'wrongpassword',
        ])->assertStatus(429);
    }

    public function test_login_ganti_email_tidak_menghindari_ip_limit(): void
    {
        $user = User::factory()->create([
            'email' => 'realuser@example.com',
            'password' => Hash::make('password123'),
        ]);

        // 10 percobaan gagal dgn email acak.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => "random{$i}@example.com",
                'password' => 'wrongpassword',
            ])->assertStatus(401);
        }

        // Ganti email lain — tetap 429 karena IP global dulu yg terbatas.
        $this->postJson('/api/auth/login', [
            'email' => 'realuser@example.com',
            'password' => 'password123',
        ])->assertStatus(429);
    }

    /* ─── Register rate limit ───────────────────────────────────────────── */

    public function test_register_rate_limited_per_ip(): void
    {
        $payload = fn (int $i) => [
            'name' => "User {$i}",
            'email' => "user{$i}@example.com",
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // 10 register sukses dulu (10/mnt per IP).
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/register', $payload($i))->assertStatus(201);
        }

        // Ke-11 -> 429.
        $this->postJson('/api/auth/register', $payload(11))->assertStatus(429);
    }
}
