<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_success_shares_flash_success_via_inertia(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('diagnostic-sessions.create'));
        $response->assertSessionHas('success', 'Berhasil masuk ke akun.');

        // Flash dibagikan ke halaman Inertia berikutnya untuk Toast global.
        $this->get('/diagnostic-sessions/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('DiagnosticSession/Create')
                ->where('flash.success', 'Berhasil masuk ke akun.')
                ->where('flash.error', null));
    }

    public function test_login_failure_keeps_validation_errors_inline_without_flash(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $response->assertSessionMissing('error');
        $response->assertSessionMissing('success');
    }

    public function test_logout_shares_flash_success(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/')
            ->assertSessionHas('success', 'Berhasil keluar dari akun.');
    }

    public function test_admin_crud_shares_flash_success(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.laptops.store'), [
            'brand' => 'Asus',
            'model' => 'Vivobook 14',
            'price' => 8500000,
            'processor' => 'Intel Core i5-1235U',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris Xe',
            'battery_wh' => 42,
            'weight_kg' => 1.4,
        ]);

        $response->assertRedirect(route('admin.laptops.index'));
        $response->assertSessionHas('success', 'Data laptop berhasil ditambahkan.');
    }

    public function test_flash_session_is_not_shared_on_subsequent_requests(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        // Request pertama memakai flash; request berikutnya tidak lagi membagikannya.
        $this->get('/diagnostic-sessions/create');

        $this->get('/diagnostic-sessions/create')
            ->assertInertia(fn ($page) => $page
                ->where('flash.success', null)
                ->where('flash.error', null));
    }
}
