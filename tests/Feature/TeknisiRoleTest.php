<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\User;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Role teknisi, alur verifikasi spesifikasi, dan pengamanannya.
 */
class TeknisiRoleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function teknisi(): User
    {
        return User::factory()->create(['role' => 'teknisi']);
    }

    private function mahasiswa(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    public function test_mahasiswa_tidak_bisa_membuka_panel_teknisi(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('teknisi.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_bisa_membuka_panel_teknisi(): void
    {
        $this->actingAs($this->admin())
            ->get(route('teknisi.dashboard'))
            ->assertOk();
    }

    public function test_teknisi_dapat_membuka_panel_dan_pengajuan(): void
    {
        $teknisi = $this->teknisi();

        $this->actingAs($teknisi)
            ->get(route('teknisi.dashboard'))
            ->assertOk();

        $this->actingAs($teknisi)
            ->get(route('teknisi.submissions.index'))
            ->assertOk();

        $this->actingAs($teknisi)
            ->get(route('admin.verifications.index'))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.verifications.index'))
            ->assertOk();

        $this->actingAs($teknisi)
            ->get(route('teknisi.verifications.history'))
            ->assertOk();
    }

    public function test_teknisi_mengajukan_spesifikasi_status_pending(): void
    {
        $teknisi = $this->teknisi();

        $response = $this->actingAs($teknisi)->post(route('teknisi.laptops.store'), [
            'brand' => 'Lenovo',
            'model' => 'IdeaPad Teknisi',
            'price' => 12500000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris',
            'battery_wh' => 56,
            'weight_kg' => 1.6,
        ]);

        $response->assertRedirect(route('teknisi.submissions.index'));

        $this->assertDatabaseHas('laptop_specs', [
            'brand' => 'Lenovo',
            'model' => 'IdeaPad Teknisi',
            'verification_status' => 'pending',
            'submitted_by' => $teknisi->id,
        ]);

        $this->assertDatabaseHas('laptop_verifications', [
            'laptop_spec_id' => LaptopSpec::where('model', 'IdeaPad Teknisi')->first()->id,
            'submitted_by' => $teknisi->id,
            'status' => 'pending',
        ]);
    }

    public function test_spesifikasi_belum_verified_tidak_masuk_rekomendasi(): void
    {
        $teknisi = $this->teknisi();

        $this->actingAs($teknisi)->post(route('teknisi.laptops.store'), [
            'brand' => 'Acer',
            'model' => 'Aspire Pending',
            'price' => 11000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris',
            'weight_kg' => 1.7,
        ]);

        $spec = LaptopSpec::where('model', 'Aspire Pending')->first();
        $this->assertSame('pending', $spec->verification_status);

        $session = DiagnosticSession::factory()->create([
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '10000000 - 15000000'],
        ]);

        $candidates = (new ForwardChainingService)->generateRecommendations($session);

        $this->assertArrayNotHasKey($spec->id, $candidates, 'Spesifikasi pending tidak boleh masuk kandidat rekomendasi.');
    }

    public function test_hanya_spesifikasi_verified_dan_aktif_masuk_kandidat_rekomendasi(): void
    {
        $base = [
            'price' => 12000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris',
            'battery_wh' => 56,
            'weight_kg' => 1.6,
        ];

        $verifiedActive = LaptopSpec::factory()->create($base + [
            'brand' => 'Asus', 'model' => 'Verified Active',
            'is_active' => true, 'verification_status' => 'verified',
        ]);
        $pendingActive = LaptopSpec::factory()->create($base + [
            'brand' => 'Asus', 'model' => 'Pending Active',
            'is_active' => true, 'verification_status' => 'pending',
        ]);
        $rejectedActive = LaptopSpec::factory()->create($base + [
            'brand' => 'Asus', 'model' => 'Rejected Active',
            'is_active' => true, 'verification_status' => 'rejected',
        ]);
        $verifiedInactive = LaptopSpec::factory()->create($base + [
            'brand' => 'Asus', 'model' => 'Verified Inactive',
            'is_active' => false, 'verification_status' => 'verified',
        ]);

        $session = DiagnosticSession::factory()->create([
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '10000000 - 15000000'],
        ]);

        $candidates = (new ForwardChainingService)->generateRecommendations($session);

        $this->assertArrayHasKey($verifiedActive->id, $candidates);
        $this->assertArrayNotHasKey($pendingActive->id, $candidates);
        $this->assertArrayNotHasKey($rejectedActive->id, $candidates);
        $this->assertArrayNotHasKey($verifiedInactive->id, $candidates);
    }

    public function test_tanpa_spesifikasi_verified_tidak_ada_kandidat_rekomendasi(): void
    {
        $base = [
            'price' => 12000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris',
            'battery_wh' => 56,
            'weight_kg' => 1.6,
        ];

        LaptopSpec::factory()->create($base + [
            'brand' => 'Asus', 'model' => 'Pending Only',
            'is_active' => true, 'verification_status' => 'pending',
        ]);
        LaptopSpec::factory()->create($base + [
            'brand' => 'Asus', 'model' => 'Rejected Only',
            'is_active' => true, 'verification_status' => 'rejected',
        ]);

        $session = DiagnosticSession::factory()->create([
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '10000000 - 15000000'],
        ]);

        $this->assertSame([], (new ForwardChainingService)->generateRecommendations($session));
    }

    public function test_teknisi_tidak_bisa_menyetujui_pengajuan_sendiri(): void
    {
        $teknisi = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'pending',
            'submitted_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->patch(route('admin.verifications.approve', $spec->id))
            ->assertForbidden();

        $this->actingAs($teknisi)
            ->patch(route('admin.verifications.reject', $spec->id), ['note' => 'Tidak sesuai'])
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.verifications.index'))
            ->assertOk();

        $this->assertSame('pending', $spec->fresh()->verification_status);
    }

    public function test_penolakan_wajib_dengan_alasan(): void
    {
        $teknisi = $this->teknisi();
        $other = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'pending',
            'submitted_by' => $other->id,
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.verifications.reject', $spec->id), ['note' => ''])
            ->assertSessionHasErrors('note');
    }

    public function test_hanya_admin_dapat_menyetujui_pengajuan(): void
    {
        $admin = $this->admin();
        $teknisi = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'pending',
            'submitted_by' => $teknisi->id,
        ]);

        $this->actingAs($this->teknisi())
            ->patch(route('admin.verifications.approve', $spec->id), ['note' => 'OK'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.verifications.approve', $spec->id), ['note' => 'OK'])
            ->assertRedirect();

        $this->assertSame('verified', $spec->fresh()->verification_status);
        $this->assertSame($admin->id, $spec->fresh()->verified_by);
        $this->assertDatabaseHas('laptop_verifications', [
            'laptop_spec_id' => $spec->id,
            'reviewed_by' => $admin->id,
            'status' => 'approved',
            'note' => 'OK',
        ]);
    }

    public function test_teknisi_hanya_bisa_mengedit_pengajuan_sendiri(): void
    {
        $teknisi = $this->teknisi();
        $other = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'verified',
            'submitted_by' => $other->id,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.laptops.edit', $spec->id))
            ->assertForbidden();

        $this->actingAs($teknisi)
            ->put(route('teknisi.laptops.update', $spec->id), [
                'brand' => 'X',
                'model' => 'X',
                'price' => 1,
                'processor' => 'P',
                'ram_gb' => 8,
                'storage_gb' => 256,
                'graphics' => 'G',
                'weight_kg' => 1.5,
            ])
            ->assertForbidden();
    }

    public function test_pengajuan_ditolak_dapat_diedit_dan_diajukan_ulang(): void
    {
        $teknisi = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'rejected',
            'verification_note' => 'Periksa kembali harga.',
            'submitted_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->put(route('teknisi.laptops.update', $spec->id), [
                'brand' => $spec->brand,
                'model' => $spec->model,
                'price' => 12000000,
                'processor' => 'Intel Core i5',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'Intel Iris',
                'weight_kg' => 1.6,
            ])
            ->assertRedirect(route('teknisi.submissions.index'));

        $this->assertDatabaseHas('laptop_specs', [
            'id' => $spec->id,
            'verification_status' => 'pending',
            'verified_by' => null,
            'verified_at' => null,
            'verification_note' => null,
        ]);

        $this->assertDatabaseHas('laptop_verifications', [
            'laptop_spec_id' => $spec->id,
            'submitted_by' => $teknisi->id,
            'status' => 'pending',
        ]);
    }

    public function test_daftar_spesifikasi_teknisi_mengirim_id_pengaju_dan_relasi_submitter(): void
    {
        $teknisi = $this->teknisi();
        LaptopSpec::factory()->create([
            'verification_status' => 'pending',
            'submitted_by' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)
            ->get(route('teknisi.laptops.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Teknisi/Laptop/Index')
                ->where('specs.data.0.submitted_by', $teknisi->id)
                ->where('specs.data.0.submitter.name', $teknisi->name)
            );

        $this->actingAs($this->admin())
            ->get(route('admin.verifications.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Teknisi/Verification/Index')
                ->where('specs.data.0.submitter.name', $teknisi->name)
            );
    }

    public function test_teknisi_dapat_menghapus_pengajuan_pending_miliknya(): void
    {
        $teknisi = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'pending',
            'submitted_by' => $teknisi->id,
        ]);
        $spec->verifications()->create([
            'submitted_by' => $teknisi->id,
            'status' => 'pending',
        ]);

        $this->actingAs($teknisi)
            ->delete(route('teknisi.laptops.destroy', $spec->id))
            ->assertRedirect(route('teknisi.submissions.index'));

        $this->assertDatabaseMissing('laptop_specs', ['id' => $spec->id]);
        $this->assertDatabaseMissing('laptop_verifications', ['laptop_spec_id' => $spec->id]);
    }

    public function test_teknisi_tidak_dapat_menghapus_pengajuan_teknisi_lain(): void
    {
        $pemilik = $this->teknisi();
        $teknisiLain = $this->teknisi();
        $spec = LaptopSpec::factory()->create([
            'verification_status' => 'pending',
            'submitted_by' => $pemilik->id,
        ]);

        $this->actingAs($teknisiLain)
            ->delete(route('teknisi.laptops.destroy', $spec->id))
            ->assertForbidden();

        $this->assertDatabaseHas('laptop_specs', ['id' => $spec->id]);
    }

    public function test_teknisi_tidak_dapat_menghapus_pengajuan_terverifikasi_atau_ditolak(): void
    {
        $teknisi = $this->teknisi();

        foreach (['verified', 'rejected'] as $status) {
            $spec = LaptopSpec::factory()->create([
                'verification_status' => $status,
                'submitted_by' => $teknisi->id,
            ]);

            $this->actingAs($teknisi)
                ->delete(route('teknisi.laptops.destroy', $spec->id))
                ->assertStatus(422);

            $this->assertDatabaseHas('laptop_specs', ['id' => $spec->id]);
        }
    }

    public function test_admin_menyimpan_spesifikasi_langsung_verified(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.laptops.store'), [
            'brand' => 'Dell',
            'model' => 'XPS Admin',
            'price' => 20000000,
            'processor' => 'Intel Core i7',
            'ram_gb' => 32,
            'storage_gb' => 1024,
            'graphics' => 'NVIDIA RTX',
            'weight_kg' => 1.8,
        ]);

        $this->assertDatabaseHas('laptop_specs', [
            'model' => 'XPS Admin',
            'verification_status' => 'verified',
            'verified_by' => $admin->id,
        ]);
    }

    public function test_role_registrasi_selalu_mahasiswa(): void
    {
        $this->post(route('register'), [
            'name' => 'Mahasiswa Baru',
            'email' => 'maba@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'maba@example.com',
            'role' => 'user',
        ]);
    }
}
