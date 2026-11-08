<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Test untuk perbaikan security: rate limiting diagnosis, endpoint riwayat
 * diagnosis (GET /api/diagnostic-sessions), dan pentingnya ID pemilik.
 *
 * Tidak mengubah test existing — file ini terpisah.
 */
class ApiDiagnosisSecurityTest extends TestCase
{
    use RefreshDatabase;

    /* ─── Rate limiting diagnosis per user ──────────────────────────────── */

    public function test_diagnosis_rate_limited_per_user(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // 10 diagnosis diizinkan; ke-11 harus 429.
        for ($i = 0; $i < 10; $i++) {
            $response = $this->withHeader('Authorization', "Bearer {$token}")
                ->postJson('/api/diagnostic-sessions', [
                    'input_facts' => ['usage' => 'kuliah', 'budget_range' => '5000000'],
                ]);
            // Bisa gagal validasi 422 (fakta tidak lengkap) ATAU sukses 200,
            // yang penting bukan 429 sebelum batas.
            $this->assertNotEquals(429, $response->status());
        }

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/diagnostic-sessions', [
                'input_facts' => ['usage' => 'kuliah', 'budget_range' => '5000000'],
            ]);
        $response->assertStatus(429);
    }

    public function test_diagnosis_rate_limit_separate_per_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $tokenA = $userA->createToken('token-a')->plainTextToken;
        $tokenB = $userB->createToken('token-b')->plainTextToken;

        // User A habiskan kuota 10.
        for ($i = 0; $i < 10; $i++) {
            $this->withHeader('Authorization', "Bearer {$tokenA}")
                ->postJson('/api/diagnostic-sessions', [
                    'input_facts' => ['usage' => 'kuliah', 'budget_range' => '5000000'],
                ]);
        }

        // Reset guard: cegah cached user A bocor ke request user B.
        // (Feature test Laravel memakai 1 app instance utk seluruh request
        // dalam satu test — auth guard menyimpan user dari request sebelumnya.)
        app('auth')->forgetGuards();

        // User A sudah 429.
        $ra = $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->postJson('/api/diagnostic-sessions', [
                'input_facts' => ['usage' => 'kuliah', 'budget_range' => '5000000'],
            ]);
        $ra->assertStatus(429);

        // Reset guard lagi sebelum request user B.
        app('auth')->forgetGuards();

        // User B masih bisa (bucket terpisah).
        $rb = $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->postJson('/api/diagnostic-sessions', [
                'input_facts' => ['usage' => 'kuliah', 'budget_range' => '5000000'],
            ]);
        $this->assertNotEquals(429, $rb->status());
    }

    /* ─── Riwayat diagnosis (GET /api/diagnostic-sessions) ──────────────── */

    public function test_index_api_requires_authentication(): void
    {
        $this->getJson('/api/diagnostic-sessions')->assertStatus(401);
    }

    public function test_index_api_only_returns_own_sessions(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        // Buat 1 sesi milik owner, 1 milik other.
        $ownerSession = DiagnosticSession::create([
            'user_id' => $owner->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);
        DiagnosticSession::create([
            'user_id' => $other->id,
            'input_facts' => ['usage' => 'gaming'],
            'status' => 'completed',
        ]);

        $token = $owner->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions');

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame($ownerSession->id, $response->json('data.0.id'));
    }

    public function test_index_api_pagination(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        for ($i = 0; $i < 25; $i++) {
            DiagnosticSession::create([
                'user_id' => $user->id,
                'input_facts' => ['usage' => 'kuliah'],
                'status' => 'completed',
            ]);
        }

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions?per_page=10&page=1');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
        $this->assertSame(25, $response->json('meta.total'));
        $this->assertSame(1, $response->json('meta.current_page'));
        $this->assertSame(3, $response->json('meta.last_page'));
    }

    public function test_index_api_status_filter(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);
        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'gaming'],
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions?status=completed');

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('completed', $response->json('data.0.status'));
    }

    public function test_index_api_search_by_usage(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'programming'],
            'status' => 'completed',
        ]);
        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions?search=program');

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('programming', $response->json('data.0.input_facts.usage'));
    }

    public function test_index_api_sort_whitelist_ignores_unknown_columns(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);
        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'gaming'],
            'status' => 'pending',
        ]);

        // Kolom acak bukan kolom nyata — harus diabaikan (fallback created_at DESC),
        // bukan error SQL injection.
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions?sort=-evil;drop');

        $response->assertStatus(200);
        // id DESC — created_at sama hampir, id menang di tiebreaker.
        $this->assertGreaterThan(
            $response->json('data.1.id'),
            $response->json('data.0.id')
        );
    }

    public function test_index_api_recommendation_rank_one_included(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $spec = LaptopSpec::create([
            'brand' => 'ASUS',
            'model' => 'VivoBook',
            'price' => 6500000,
            'processor' => 'Intel Core i3',
            'ram_gb' => 8,
            'storage_gb' => 256,
            'graphics' => 'Intel UHD',
            'weight_kg' => 1.6,
        ]);

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);

        Recommendation::create([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $spec->id,
            'rank' => 1,
            'match_reason' => 'Cocok',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions');

        $response->assertStatus(200);
        $recommendations = $response->json('data.0.recommendations');
        $this->assertNotEmpty($recommendations);
        $this->assertSame(1, $recommendations[0]['rank']);
        $this->assertSame('ASUS', $recommendations[0]['laptopSpec']['brand']);
        $this->assertSame('VivoBook', $recommendations[0]['laptopSpec']['model']);
    }

    public function test_index_api_does_not_expose_user_relation(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/diagnostic-sessions');

        $response->assertStatus(200);
        $response->assertJsonMissingPath('data.0.user');
    }

    public function test_show_api_does_not_expose_user_relation(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/diagnostic-sessions/{$session->id}");

        $response->assertStatus(200);
        $response->assertJsonMissingPath('data.user');
    }

    public function test_show_api_keeps_ownership(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $session = DiagnosticSession::create([
            'user_id' => $owner->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);

        $intruderToken = $intruder->createToken('intruder')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$intruderToken}")
            ->getJson("/api/diagnostic-sessions/{$session->id}")
            ->assertStatus(403);
    }
}
