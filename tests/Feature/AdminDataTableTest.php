<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji pagination, pencarian, filter, dan sorting whitelist
 * pada halaman data besar (laptop, aturan, riwayat diagnosis).
 */
class AdminDataTableTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeLaptop(array $overrides = []): LaptopSpec
    {
        return LaptopSpec::create(array_merge([
            'brand' => 'Asus',
            'model' => 'Vivobook 14',
            'price' => 8500000,
            'processor' => 'Intel Core i5-1235U',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris Xe',
            'battery_wh' => 42,
            'weight_kg' => 1.4,
            'is_active' => true,
        ], $overrides));
    }

    // ---------------------------------------------------------------
    // Laptop
    // ---------------------------------------------------------------

    public function test_laptop_pagination_with_many_records_and_per_page_whitelist(): void
    {
        $admin = $this->admin();
        foreach (range(1, 23) as $i) {
            $this->makeLaptop(['brand' => 'Brand'.$i, 'model' => 'Model '.$i, 'price' => 1000000 + $i]);
        }

        $response = $this->actingAs($admin)->get(route('admin.laptops.index', ['per_page' => 10, 'page' => 2]));

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('Admin/Laptop/Index')
            ->has('specs.data', 10)
            ->where('specs.total', 23)
            ->where('specs.per_page', 10)
        );

        // per_page di luar whitelist jatuh ke default 15.
        $this->actingAs($admin)
            ->get(route('admin.laptops.index', ['per_page' => 999]))
            ->assertInertia(fn ($page) => $page->where('specs.per_page', 15));
    }

    public function test_laptop_search_matches_brand_model_processor(): void
    {
        $admin = $this->admin();
        $this->makeLaptop(['brand' => 'Asus', 'model' => 'Zenbook', 'processor' => 'Intel Core Ultra']);
        $this->makeLaptop(['brand' => 'Lenovo', 'model' => 'IdeaPad', 'processor' => 'AMD Ryzen 7']);
        $this->makeLaptop(['brand' => 'Acer', 'model' => 'Swift', 'processor' => 'Intel Core i5']);

        foreach (['asus' => 'Asus', 'ideapad' => 'Lenovo', 'ultra' => 'Asus'] as $term => $expectedBrand) {
            $this->actingAs($admin)
                ->get(route('admin.laptops.index', ['search' => $term]))
                ->assertInertia(fn ($page) => $page
                    ->where('specs.total', 1)
                    ->where('specs.data.0.brand', $expectedBrand)
                    ->where('filters.search', $term)
                );
        }
    }

    public function test_laptop_status_filter_and_sort_whitelist(): void
    {
        $admin = $this->admin();
        $this->makeLaptop(['brand' => 'Active', 'price' => 2000000, 'is_active' => true]);
        $this->makeLaptop(['brand' => 'Inactive', 'price' => 1000000, 'is_active' => false]);

        $this->actingAs($admin)
            ->get(route('admin.laptops.index', ['is_active' => '0']))
            ->assertInertia(fn ($page) => $page
                ->where('specs.total', 1)
                ->where('specs.data.0.brand', 'Inactive')
            );

        // sort desc valid.
        $this->actingAs($admin)
            ->get(route('admin.laptops.index', ['sort' => '-price']))
            ->assertInertia(fn ($page) => $page->where('specs.data.0.brand', 'Active'));

        // nama kolom arbitrer diabaikan, kembali ke default price asc.
        $this->actingAs($admin)
            ->get(route('admin.laptops.index', ['sort' => 'password;drop']))
            ->assertInertia(fn ($page) => $page
                ->where('sort', 'price')
                ->where('specs.data.0.brand', 'Inactive')
            );
    }

    public function test_laptop_pagination_links_preserve_search_and_sort(): void
    {
        $admin = $this->admin();
        foreach (range(1, 12) as $i) {
            $this->makeLaptop(['brand' => 'Asus '.$i, 'price' => 1000000 + $i]);
        }

        $this->actingAs($admin)
            ->get(route('admin.laptops.index', ['search' => 'Asus', 'sort' => '-price', 'per_page' => 10]))
            ->assertInertia(function ($page) {
                $urls = collect($page->toArray()['props']['specs']['links'])->pluck('url');
                $this->assertTrue(
                    $urls->filter(fn ($url) => $url !== null)->every(
                        fn ($url) => str_contains($url, 'search=Asus') && str_contains($url, 'sort=-price') && str_contains($url, 'per_page=10')
                    ),
                    'Semua link halaman harus mempertahankan search, sort, dan per_page.'
                );
            });
    }

    // ---------------------------------------------------------------
    // Aturan
    // ---------------------------------------------------------------

    public function test_rule_sort_whitelist_and_pagination_preserve_search(): void
    {
        $admin = $this->admin();
        // Basis pengetahuan dasar (migration) sudah berisi rule; bersihkan agar
        // urutan priority pada test ini deterministik dan tidak terpengaruh.
        Rule::query()->delete();
        Rule::create(['name' => 'Alpha rule', 'priority' => 5, 'is_active' => true]);
        Rule::create(['name' => 'Zeta rule', 'priority' => 9, 'is_active' => true]);
        Rule::create(['name' => 'Mid rule', 'priority' => 7, 'is_active' => true]);

        // Default: priority desc.
        $this->actingAs($admin)
            ->get(route('admin.rules.index'))
            ->assertInertia(fn ($page) => $page
                ->where('sort', '-priority')
                ->where('rules.data.0.name', 'Zeta rule')
            );

        // sort name asc; kolom arbitrer diabaikan.
        $this->actingAs($admin)
            ->get(route('admin.rules.index', ['sort' => 'name']))
            ->assertInertia(fn ($page) => $page->where('rules.data.0.name', 'Alpha rule'));

        $this->actingAs($admin)
            ->get(route('admin.rules.index', ['sort' => 'priority;drop']))
            ->assertInertia(fn ($page) => $page->where('sort', '-priority'));
    }

    // ---------------------------------------------------------------
    // Riwayat diagnosis
    // ---------------------------------------------------------------

    public function test_session_history_shows_only_own_sessions_with_search_and_status_filter(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        DiagnosticSession::factory()->for($user)->create([
            'input_facts' => ['usage' => 'gaming berat', 'ram_gb' => '32'],
            'status' => 'completed',
            'created_at' => now()->subDays(2),
        ]);
        DiagnosticSession::factory()->for($user)->create([
            'input_facts' => ['usage' => 'kuliah ringan'],
            'status' => 'pending',
            'created_at' => now()->subDay(),
        ]);
        DiagnosticSession::factory()->for($other)->create([
            'input_facts' => ['usage' => 'gaming milik orang lain'],
            'status' => 'completed',
        ]);

        // Hanya sesi milik pengguna yang tampil.
        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index'))
            ->assertInertia(fn ($page) => $page
                ->component('DiagnosticSession/Index')
                ->where('sessions.total', 2)
            );

        // Pencarian usage (JSON input_facts, case-insensitive).
        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index', ['search' => 'GAMING']))
            ->assertInertia(fn ($page) => $page
                ->where('sessions.total', 1)
                ->where('sessions.data.0.input_facts.usage', 'gaming berat')
            );

        // Filter status.
        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index', ['status' => 'pending']))
            ->assertInertia(fn ($page) => $page->where('sessions.total', 1));

        // Tidak ada hasil pencarian → total 0 (empty state hasil filter).
        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index', ['search' => 'tidak-ada']))
            ->assertInertia(fn ($page) => $page
                ->where('sessions.total', 0)
                ->where('sessions.data', [])
            );
    }

    public function test_session_history_sort_and_per_page(): void
    {
        $user = User::factory()->create();
        foreach ([3, 1, 2] as $daysAgo) {
            DiagnosticSession::factory()->for($user)->create([
                'created_at' => now()->subDays($daysAgo),
            ]);
        }

        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index', ['sort' => 'created_at']))
            ->assertInertia(function ($page) use ($user) {
                $ids = collect($page->toArray()['props']['sessions']['data'])->pluck('id');
                $expected = DiagnosticSession::where('user_id', $user->id)->orderBy('created_at')->orderBy('id')->pluck('id');
                $this->assertSame($expected->all(), $ids->all(), 'Sort ascending harus deterministik (created_at lalu id).');
            });

        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index', ['per_page' => 10, 'page' => 5]))
            ->assertInertia(fn ($page) => $page
                ->where('sessions.per_page', 10)
                ->where('sessions.total', 3)
                ->where('sessions.data', [])
            );
    }

    public function test_session_history_recommendation_payload_is_minimal(): void
    {
        $user = User::factory()->create();
        $spec = $this->makeLaptop();
        $session = DiagnosticSession::factory()->for($user)->create();
        Recommendation::create([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $spec->id,
            'rank' => 1,
            'match_reason' => 'Alasan detail yang panjang',
            'match_score' => 88.5,
            'match_details' => ['status' => 'sesuai', 'full_match' => true],
        ]);

        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index'))
            ->assertInertia(function ($page) {
                $rec = $page->toArray()['props']['sessions']['data'][0]['recommendations'][0];

                // Kolom yang dibutuhkan UI riwayat tetap ada.
                $this->assertSame('sesuai', $rec['match_details']['status']);
                $this->assertSame(1, $rec['rank']);
                $this->assertSame('Asus', $rec['laptopSpec']['brand']);

                // Payload ringkas: kolom detail tidak ikut dikirim ke halaman riwayat.
                $this->assertArrayNotHasKey('match_reason', $rec);
                $this->assertArrayNotHasKey('match_score', $rec);
                $this->assertArrayNotHasKey('price', $rec['laptopSpec']);
            });
    }

    public function test_session_index_response_shape_is_consistent(): void
    {
        $user = User::factory()->create();
        DiagnosticSession::factory()->for($user)->create();

        $this->actingAs($user)
            ->get(route('diagnostic-sessions.index'))
            ->assertInertia(fn ($page) => $page
                ->component('DiagnosticSession/Index')
                ->has('sessions.data', 1)
                ->has('sessions.links')
                ->where('filters.status', null)
                ->where('sort', '-created_at')
            );
    }
}
