<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin riwayat diagnosis: daftar seluruh sesi + detail, read-only,
 * proteksi akses. Membuka halaman tidak mengubah data.
 */
class AdminSessionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeSession(User $user, array $facts = []): DiagnosticSession
    {
        return DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '< 10000000'],
        ] + $facts);
    }

    public function test_admin_can_list_all_sessions_across_users(): void
    {
        $admin = $this->admin();
        $u1 = User::factory()->create(['role' => 'user', 'name' => 'Alice', 'email' => 'alice@ex.com']);
        $u2 = User::factory()->create(['role' => 'user', 'name' => 'Bob', 'email' => 'bob@ex.com']);
        $this->makeSession($u1, ['usage' => 'programming']);
        $this->makeSession($u2, ['usage' => 'kuliah']);

        $response = $this->actingAs($admin)->get(route('admin.sessions.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Session/Index')
            ->has('sessions.data', 2)
        );
    }

    public function test_regular_user_cannot_access_admin_sessions(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->makeSession($user);

        $response = $this->actingAs($user)->get(route('admin.sessions.index'));

        $response->assertStatus(403);
    }

    public function test_admin_can_view_session_detail_of_another_user(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'user', 'name' => 'Owner']);

        $spec = LaptopSpec::create([
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2, 'is_active' => true,
        ]);
        $session = $this->makeSession($owner, ['usage' => 'programming']);
        $session->inference_result = [
            'log' => [
                ['rule_id' => 1, 'rule_name' => 'Programming Berat', 'applied_at' => now()->toISOString(), 'new_facts' => ['rec_ram_gb' => '16']],
            ],
            'final_facts' => ['usage' => 'programming', 'rec_ram_gb' => '16'],
            'iterations' => 1,
        ];
        $session->status = 'completed';
        $session->laptop_spec_id = $spec->id;
        $session->save();
        $session->recommendations()->create([
            'laptop_spec_id' => $spec->id,
            'rank' => 1,
            'match_reason' => 'Spesifikasi sesuai',
            'match_details' => ['status' => 'sesuai'],
        ]);

        $response = $this->actingAs($admin)->get(route('admin.sessions.show', $session));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Session/Show')
            ->has('session.id')
            ->has('recommendations', 1)
        );
    }

    public function test_opening_session_list_does_not_modify_data(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'user']);
        $session = $this->makeSession($owner, ['usage' => 'kuliah']);

        $before = $session->fresh()->toArray();

        $this->actingAs($admin)->get(route('admin.sessions.index'));
        $this->actingAs($admin)->get(route('admin.sessions.show', $session));

        $after = $session->fresh()->toArray();
        $this->assertSame($before, $after, 'Membuka daftar/detail tidak boleh mengubah data');
    }

    public function test_admin_session_index_supports_search_and_status_filter(): void
    {
        $admin = $this->admin();
        $u1 = User::factory()->create(['role' => 'user', 'name' => 'Alice', 'email' => 'alice@ex.com']);
        $u2 = User::factory()->create(['role' => 'user', 'name' => 'Budi', 'email' => 'budi@ex.com']);
        $s1 = $this->makeSession($u1, ['usage' => 'programming']);
        $this->makeSession($u2, ['usage' => 'kuliah']);

        // Cari berdasarkan nama pengguna.
        $response = $this->actingAs($admin)->get(route('admin.sessions.index', ['search' => 'Alice']));
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page->has('sessions.data', 1));

        // Filter status.
        $response = $this->actingAs($admin)->get(route('admin.sessions.index', ['status' => $s1->status]));
        $response->assertStatus(200);
    }

    public function test_route_middleware_auth_and_admin(): void
    {
        $routes = [
            'admin.sessions.index' => [\App\Http\Controllers\Admin\SessionController::class, 'index', 'GET'],
            'admin.sessions.show' => [\App\Http\Controllers\Admin\SessionController::class, 'show', 'GET'],
        ];

        foreach ($routes as $name => [$controller, $method, $verb]) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route bernama {$name} harus terdaftar");
            $this->assertSame("{$controller}@{$method}", $route->getActionName());
            $this->assertContains($verb, $route->methods());
            $middleware = array_map('strval', $route->gatherMiddleware());
            $this->assertContains('admin', $middleware, "Route {$name} wajib middleware admin");
            $this->assertContains('auth', $middleware, "Route {$name} wajib middleware auth");
        }

        $this->assertSame('/admin/sessions', parse_url(route('admin.sessions.index'), PHP_URL_PATH));
    }
}
