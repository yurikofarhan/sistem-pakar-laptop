<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosticSessionAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_diagnostic_session_create(): void
    {
        $response = $this->get(route('diagnostic-sessions.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_diagnostic_session_create(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('diagnostic-sessions.create'));

        $response->assertStatus(200);
    }

    public function test_create_page_does_not_send_laptop_catalog_payload(): void
    {
        // Form diagnosis hanya memakai input_facts; katalog laptop tidak
        // dipakai halaman ini sehingga tidak boleh ikut dikirim.
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('diagnostic-sessions.create'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('DiagnosticSession/Create')
            ->missing('laptopSpecs')
        );
    }

    public function test_guest_cannot_access_diagnostic_session_index(): void
    {
        $response = $this->get(route('diagnostic-sessions.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_unimplemented_edit_update_destroy_routes_are_not_registered(): void
    {
        // edit/update/destroy tidak pernah diimplementasikan di controller
        // (500 bila terdaftar). Regresi: jangan didaftarkan ulang.
        $user = User::factory()->create();
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);

        $this->actingAs($user)->get(route('diagnostic-sessions.show', $session->id))->assertOk();

        $this->assertTrue(
            app('router')->getRoutes()->getByName('diagnostic-sessions.edit') === null
            && app('router')->getRoutes()->getByName('diagnostic-sessions.update') === null
            && app('router')->getRoutes()->getByName('diagnostic-sessions.destroy') === null,
            'Route edit/update/destroy yang tidak ada method-nya tidak boleh terdaftar'
        );
    }

    public function test_authenticated_user_can_access_diagnostic_session_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('diagnostic-sessions.index'));

        $response->assertStatus(200);
    }
}
