<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\UserController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Manajemen pengguna admin (Stage 6): daftar/cari/filter, ubah role,
 * dan reset password — termasuk jaring pengaman role admin terakhir.
 */
class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    // ------------------------------------------------------------
    // Registrasi route (regresi navigasi menu Pengguna)
    // ------------------------------------------------------------

    public function test_user_routes_registered_with_correct_action_and_admin_middleware(): void
    {
        $routes = [
            'admin.users.index' => [UserController::class, 'index', 'GET'],
            'admin.users.role' => [UserController::class, 'updateRole', 'PATCH'],
            'admin.users.password' => [UserController::class, 'updatePassword', 'PATCH'],
        ];

        foreach ($routes as $name => [$controller, $method, $verb]) {
            $route = app('router')->getRoutes()->getByName($name);

            $this->assertNotNull($route, "Route bernama {$name} harus terdaftar");

            $this->assertSame(
                "{$controller}@{$method}",
                $route->getActionName(),
                "Route {$name} harus mengarah ke action yang benar"
            );

            $this->assertContains($verb, $route->methods(), "Route {$name} harus menerima method {$verb}");

            $middleware = array_map('strval', $route->gatherMiddleware());
            // Alias 'admin' didaftarkan di bootstrap/app.php -> EnsureAdmin.
            $this->assertContains('admin', $middleware, "Route {$name} wajib middleware admin");
            $this->assertContains('auth', $middleware, "Route {$name} wajib middleware auth");
        }

        // URL aktual — inilah yang dipakai link AdminLayout (route.ts peta statis).
        // route() Laravel menghasilkan URL absolut; cocokkan path-nya saja.
        $this->assertSame('/admin/users', parse_url(route('admin.users.index'), PHP_URL_PATH));
    }

    public function test_opening_user_list_renders_inertia_page_not_redirect_to_home(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Admin/User/Index'));

        // Bukan redirect — halaman langsung dirender.
        $this->assertFalse($response->isRedirect(), 'Request admin ke /admin/users tidak boleh redirect');
    }

    public function test_admin_can_create_new_user_with_valid_data(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Pengguna Baru',
                'email' => 'pengguna.baru@example.test',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
                'role' => 'user',
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Pengguna Baru',
            'email' => 'pengguna.baru@example.test',
            'role' => 'user',
        ]);

        $newUser = User::where('email', 'pengguna.baru@example.test')->first();
        $this->assertTrue(Hash::check('PasswordBaru123!', $newUser->password));
    }

    public function test_create_user_rejects_duplicate_email(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'duplikat@example.test']);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Duplikat',
                'email' => 'duplikat@example.test',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
                'role' => 'user',
            ]);

        $response->assertSessionHasErrors('email');
        $this->assertCount(1, User::where('email', 'duplikat@example.test')->get());
    }

    public function test_create_user_rejects_mismatched_password_confirmation(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Pengguna',
                'email' => 'pengguna@example.test',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordSalah999!',
                'role' => 'user',
            ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'pengguna@example.test']);
    }

    public function test_create_user_rejects_invalid_role(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Pengguna',
                'email' => 'pengguna@example.test',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
                'role' => 'superadmin',
            ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'pengguna@example.test']);
    }

    public function test_regular_user_cannot_create_new_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Pengguna Baru',
                'email' => 'pengguna.baru@example.test',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
                'role' => 'user',
            ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'pengguna.baru@example.test']);
    }

    // ------------------------------------------------------------
    // Akses & daftar
    // ------------------------------------------------------------

    public function test_admin_can_view_user_list(): void
    {
        $admin = $this->admin();
        User::factory()->count(3)->create(['role' => 'user']);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/User/Index')
            ->has('users.data', 4) // 3 user + 1 admin
            ->has('filters')
            ->has('sort')
        );
    }

    public function test_guest_is_redirected_from_user_list(): void
    {
        $response = $this->get(route('admin.users.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_user_management_endpoints(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($user)
            ->patch(route('admin.users.role', $target->id), ['role' => 'admin'])
            ->assertStatus(403);
        $this->actingAs($user)
            ->patch(route('admin.users.password', $target->id), [
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertStatus(403);

        // Target tidak berubah.
        $this->assertSame('user', $target->fresh()->role);
    }

    // ------------------------------------------------------------
    // Pencarian, filter role, pagination
    // ------------------------------------------------------------

    public function test_search_matches_name_or_email(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);
        User::factory()->create(['name' => 'Siti Rahayu', 'email' => 'siti@other.test']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'budi']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'budi@example.test')
            );

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'other.test']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.email', 'siti@other.test')
            );
    }

    public function test_role_filter_returns_only_matching_role(): void
    {
        $admin = $this->admin();
        User::factory()->count(2)->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'admin']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('users.data', 1)->where('users.data.0.id', $admin->id));

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'user']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('users.data', 2));

        // Nilai role sampah diabaikan (tanpa filter), bukan error 500.
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'superadmin;drop']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('users.data', 3));
    }

    public function test_pagination_is_server_side_and_keeps_query(): void
    {
        $admin = $this->admin();
        User::factory()->count(25)->create(['role' => 'user']);

        $response = $this->actingAs($admin)->get(
            route('admin.users.index', ['search' => 'user', 'per_page' => 10, 'page' => 2])
        );

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->where('users.per_page', 10)
            ->where('users.current_page', 2)
            ->where('filters.search', 'user')
        );

        // per_page di luar whitelist jatuh ke default 15 (tanpa 500).
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['per_page' => 999]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('users.per_page', 15));
    }

    // ------------------------------------------------------------
    // Ubah role
    // ------------------------------------------------------------

    public function test_valid_role_change_is_persisted(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role', $target->id), ['role' => 'admin']);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertSame('admin', $target->fresh()->role);
    }

    public function test_role_only_accepts_valid_values(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role', $target->id), ['role' => 'superuser']);

        $response->assertSessionHasErrors('role');
        $this->assertSame('user', $target->fresh()->role, 'Role tidak boleh berubah saat validasi gagal');

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $target->id), ['role' => 'USER;drop table users'])
            ->assertSessionHasErrors('role');
        $this->assertSame('user', $target->fresh()->role);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role', $admin->id), ['role' => 'user']);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role, 'Admin tidak boleh menurunkan role sendiri');
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->admin();
        $second = User::factory()->admin()->create();

        // Guard admin-terakhir dipicu lewat sesi basi: request pertama menurunkan
        // $second (tersisa $admin). Setelah itu peran berubah lewat query builder
        // sehingga instance admin pada sesi tetap basi role 'admin' — request
        // kedua harus ditolak, bukan mengosongkan role admin.
        $this->actingAs($admin)
            ->patch(route('admin.users.role', $second->id), ['role' => 'user'])
            ->assertSessionHas('success');
        $this->assertSame('user', $second->fresh()->role);

        User::whereKey($admin->id)->update(['role' => 'user']);
        User::whereKey($second->id)->update(['role' => 'admin']);

        $this->patch(route('admin.users.role', $second->id), ['role' => 'user'])
            ->assertSessionHas('error');
        $this->assertSame('admin', $second->fresh()->role, 'Admin terakhir tidak boleh kehilangan role admin');
    }

    public function test_demoting_one_of_two_admins_succeeds(): void
    {
        $admin = $this->admin();
        $second = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $second->id), ['role' => 'user'])
            ->assertSessionHas('success');

        $this->assertSame('user', $second->fresh()->role);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    // ------------------------------------------------------------
    // Reset password
    // ------------------------------------------------------------

    public function test_valid_password_reset_stores_correct_hash(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => 'user', 'password' => Hash::make('PasswordLama123!')]);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.password', $target->id), [
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $fresh = $target->fresh();
        $this->assertTrue(Hash::check('PasswordBaru123!', $fresh->password), 'Hash harus cocok dengan password baru');
        $this->assertFalse(Hash::check('PasswordLama123!', $fresh->password), 'Password lama tidak berlaku lagi');
        $this->assertNotSame('PasswordBaru123!', $fresh->password, 'Plaintext tidak boleh tersimpan');
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => 'user', 'password' => Hash::make('PasswordLama123!')]);

        $response = $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.password', $target->id), [
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordSalah999!',
            ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(
            Hash::check('PasswordLama123!', $target->fresh()->password),
            'Password lama tidak boleh berubah saat validasi gagal'
        );
    }

    public function test_short_password_is_rejected_by_project_policy(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->patch(route('admin.users.password', $target->id), [
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }

    // ------------------------------------------------------------
    // Keamanan data sensitif
    // ------------------------------------------------------------

    public function test_sensitive_data_not_leaked_in_list_response(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->missing('users.data.0.password')
            ->missing('users.data.0.remember_token')
            ->missing('users.data.0.email_verified_at')
        );

        // Hash admin yang sedang login pun tidak boleh muncul di body respons.
        $this->assertStringNotContainsString($admin->password, $response->getContent());
    }
}
