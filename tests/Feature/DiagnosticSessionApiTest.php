<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosticSessionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed laptop specs
        LaptopSpec::create([
            'brand' => 'Asus',
            'model' => 'ROG Strix',
            'price' => 12000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'Integrated',
            'weight_kg' => 2.0,
            'is_active' => true,
        ]);

        LaptopSpec::create([
            'brand' => 'Acer',
            'model' => 'Predator Helios',
            'price' => 25000000,
            'processor' => 'Intel Core i7',
            'ram_gb' => 16,
            'storage_gb' => 1024,
            'graphics' => 'NVIDIA',
            'weight_kg' => 2.5,
            'is_active' => true,
        ]);
    }

    public function test_diagnostic_session_success_budget_gaming(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 15000000,
                'usage' => 'gaming',
                'ram_gb' => 16,
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'session',
                'recommendations_count',
            ],
        ]);
        // Weight Scoring sudah dihapus: tidak ada lagi max_score di respons.
        $response->assertJsonMissingPath('data.max_score');
        $response->assertJsonMissingPath('data.session.inference_result.internal_provenance');

        $this->assertTrue($response->json('success'));
        $this->assertNotNull($response->json('data.session.id'));
        $this->assertEquals('completed', $response->json('data.session.status'));

        // Diagnosis baru tidak menyimpan skor sesi.
        $session = DiagnosticSession::find($response->json('data.session.id'));
        $this->assertNull($session->score);
    }

    public function test_diagnostic_session_no_match(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 5000000,
                'usage' => 'business',
            ],
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        $this->assertNotNull($response->json('data.session.id'));
        $this->assertGreaterThanOrEqual(0, $response->json('data.recommendations_count'));
    }

    public function test_diagnostic_session_validation_failed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => ['nested' => 'array'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'message',
            'errors' => ['input_facts'],
        ]);
    }

    public function test_diagnostic_session_missing_input(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', []);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'message',
            'errors' => ['input_facts'],
        ]);
    }

    public function test_api_detail_returns_legacy_recommendation_match_reason(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'business'],
            'status' => 'completed',
        ]);
        Recommendation::create([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => LaptopSpec::query()->firstOrFail()->id,
            'rank' => 1,
            'match_reason' => 'Rekomendasi lama berdasarkan kecocokan kebutuhan.',
            'match_details' => null,
        ]);

        $this->getJson("/api/diagnostic-sessions/{$session->id}")
            ->assertOk()
            ->assertJsonPath('data.recommendations.0.match_reason', 'Rekomendasi lama berdasarkan kecocokan kebutuhan.')
            ->assertJsonPath('data.recommendations.0.match_details', null);
    }

    public function test_api_detail_returns_real_explainability_payload_without_internal_provenance(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'business'],
            'status' => 'completed',
            'inference_result' => [
                'final_facts' => ['rec_ram_gb' => 16],
                'matched_rule_ids' => [123],
                'internal_provenance' => ['facts' => ['rec_ram_gb' => [
                    'final_value' => 16,
                    'supporting_rule_ids' => [123],
                    'contributions' => [[
                        'rule_id' => 123,
                        'proposed_value' => 16,
                        'merge_outcome' => 'written',
                        'resulting_value' => 16,
                        'matched_conditions' => [['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'business']],
                    ]],
                ]]],
            ],
        ]);
        $rule = Rule::create([
            'name' => 'Public explanation rule',
            'activation' => 'once',
            'is_active' => false,
            'priority' => 1,
        ]);
        $inferenceResult = $session->inference_result;
        $inferenceResult['matched_rule_ids'] = [$rule->id];
        $inferenceResult['internal_provenance']['facts']['rec_ram_gb']['supporting_rule_ids'] = [$rule->id];
        $inferenceResult['internal_provenance']['facts']['rec_ram_gb']['contributions'][0]['rule_id'] = $rule->id;
        $session->inference_result = $inferenceResult;
        $session->save();
        $laptop = LaptopSpec::query()->firstOrFail();
        Recommendation::create([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $laptop->id,
            'rank' => 1,
            'match_reason' => 'Memenuhi RAM; baterai tidak tersedia.',
            'match_details' => [
                'status' => 'alternatif',
                'full_match' => false,
                'requirements' => [
                    ['key' => 'ram_gb', 'label' => 'RAM', 'required' => '8 GB', 'actual' => '8 GB', 'passed' => true, 'evaluated' => true],
                    ['key' => 'battery_wh', 'label' => 'Baterai', 'required' => '50 Wh', 'actual' => null, 'passed' => false, 'evaluated' => false, 'reason' => 'Data baterai tidak tersedia.'],
                    ['key' => 'storage_gb', 'label' => 'Penyimpanan', 'required' => '1024 GB', 'actual' => '512 GB', 'passed' => false, 'evaluated' => true],
                ],
            ],
        ]);

        $this->getJson("/api/diagnostic-sessions/{$session->id}")
            ->assertOk()
            ->assertJsonPath('data.forward_chaining_explanations.0.source', 'forward_chaining')
            ->assertJsonMissingPath('data.inference_result.internal_provenance')
            ->assertJsonMissingPath('data.recommendations.0.match_details.internal_provenance')
            ->assertJsonPath('data.recommendations.0.match_details.status', 'alternatif')
            ->assertJsonPath('data.recommendations.0.match_details.requirements.0.evaluated', true)
            ->assertJsonPath('data.recommendations.0.match_details.requirements.1.actual', null)
            ->assertJsonMissingPath('data.recommendations.0.internal_provenance');
    }

    public function test_diagnostic_session_get_show_reads_legacy_score(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Data lama (pra-Forward-Chaining murni) tetap bisa dibaca.
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => [
                'budget' => 15000000,
            ],
            'status' => 'pending',
            'score' => 80,
        ]);

        $response = $this->getJson("/api/diagnostic-sessions/{$session->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => ['id', 'user_id', 'input_facts', 'status', 'score'],
        ]);
        $response->assertJsonPath('data.score', 80);
    }

    public function test_diagnostic_session_unauthorized(): void
    {
        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 15000000,
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_diagnostic_session_forward_chaining_selects_by_requirements(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 30000000,
                'usage' => 'gaming',
                'processor' => 'Intel Core i7',
                'ram_gb' => 16,
                'storage_gb' => 1024,
                'graphics' => 'NVIDIA',
            ],
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        $response->assertJsonMissingPath('data.max_score');

        // Seleksi boolean: Predator memenuhi i7/16GB/1024GB; ROG Strix
        // masuk sebagai alternatif (bukan skor rendah).
        $this->assertSame(2, $response->json('data.recommendations_count'));
        $this->assertNull($response->json('data.session.score'));

        $session = DiagnosticSession::find($response->json('data.session.id'));
        $recs = $session->recommendations()->orderBy('rank')->with('laptopSpec')->get();
        $this->assertSame('Predator Helios', $recs[0]->laptopSpec->model);
        $this->assertSame('sesuai', $recs[0]->match_details['status']);
        $this->assertNull($recs[0]->match_score);
        $this->assertSame('ROG Strix', $recs[1]->laptopSpec->model);
        $this->assertSame('alternatif', $recs[1]->match_details['status']);
        $this->assertNotEmpty($recs[1]->match_details['unmet']);
    }

    public function test_diagnostic_session_with_boolean_value(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 10000000,
                'portable' => true,
                'usage' => 'business',
            ],
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
    }

    public function test_diagnostic_session_with_numeric_value(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 12000000,
                'ram_gb' => 8,
                'weight_kg' => 2.0,
            ],
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
    }

    public function test_diagnostic_session_rejects_nested_array(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/diagnostic-sessions', [
            'input_facts' => [
                'budget' => 15000000,
                'specs' => ['nested' => 'array'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure([
            'message',
            'errors' => ['input_facts'],
        ]);
    }

    public function test_show_api_allows_owner_to_read_own_session(): void
    {
        $user = User::factory()->create();

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['budget' => 15000000],
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)->getJson("/api/diagnostic-sessions/{$session->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => ['id', 'user_id'],
        ]);
        $this->assertTrue($response->json('success'));
        $response->assertJsonPath('data.id', $session->id);
    }

    public function test_show_api_forbids_other_user_from_reading_session(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $session = DiagnosticSession::create([
            'user_id' => $owner->id,
            'input_facts' => ['budget' => 15000000],
            'status' => 'completed',
        ]);

        // Pengguna lain login, tetapi bukan pemilik sesi -> 403 (policy view).
        $response = $this->actingAs($other)->getJson("/api/diagnostic-sessions/{$session->id}");

        $response->assertStatus(403);
    }

    public function test_show_api_requires_authentication(): void
    {
        $owner = User::factory()->create();

        $session = DiagnosticSession::create([
            'user_id' => $owner->id,
            'input_facts' => ['budget' => 15000000],
            'status' => 'completed',
        ]);

        // Middleware route: auth:sanctum -> 401 untuk tamu.
        $response = $this->getJson("/api/diagnostic-sessions/{$session->id}");

        $response->assertStatus(401);
    }
}
