<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman admin baru: simulasi, validasi KB, panduan hak akses, profil.
 */
class AdminPanelToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_mengakses_simulasi_validasi_dan_panduan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.simulation.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.kb-validation.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.access-guide'))->assertOk();
    }

    public function test_simulasi_memvalidasi_input_dan_mengembalikan_json(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.simulation.run'), [])
            ->assertSessionHasErrors('facts');

        $this->actingAs($admin)->postJson(route('admin.simulation.run'), [
            'facts' => ['usage' => 'kuliah', 'graphics_need' => 'sedang'],
        ])->assertOk()->assertJsonStructure(['fired_rules', 'final_facts', 'requirements']);
    }

    public function test_non_admin_tidak_bisa_mengakses_tool_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.simulation.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.kb-validation.index'))->assertForbidden();
    }

    public function test_profile_halaman_dan_update_validasi(): void
    {
        $user = User::factory()->create(['role' => 'user', 'name' => 'Profil Awal']);

        $this->actingAs($user)->get(route('profile.edit'))->assertOk();

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Nama Baru', 'email' => $user->email])
            ->assertRedirect();

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_ganti_password_profil_memvalidasi_password_lama(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->patch(route('profile.password'), [
                'current_password' => 'salah',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertSessionHasErrors('current_password');
    }
}
