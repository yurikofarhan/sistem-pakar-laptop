<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\User;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Seleksi kandidat berbasis Forward Chaining murni (tanpa Weight Scoring).
 *
 * Menggantikan RecommendationScoringTest: tidak lagi menguji bobot/persen,
 * melainkan gerbang anggaran, persyaratan boolean (input + basis pengetahuan),
 * pengelompokan sesuai/alternatif, alasan berbasis aturan, dan kompatibilitas
 * data lama.
 */
class ForwardChainingSelectionTest extends TestCase
{
    use RefreshDatabase;

    private ForwardChainingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\LaptopDataSeeder::class);
        $this->seed(\Database\Seeders\RuleDataSeeder::class);
        $this->service = $this->app->make(ForwardChainingService::class);
    }

    private function makeSession(array $facts): DiagnosticSession
    {
        $user = User::factory()->create();

        return DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => $facts,
            'status' => 'pending',
        ]);
    }

    public function test_processor_requirement_is_boolean_minimum(): void
    {
        $session = $this->makeSession([
            'budget_range' => '< 10000000',
            'processor' => 'Intel Core i5',
            'ram_gb' => '16',
            'storage_gb' => '512',
            'usage' => 'programming',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $ideapad = LaptopSpec::where('model', 'IdeaPad Slim 3')->firstOrFail();
        $this->assertArrayHasKey($ideapad->id, $rows);

        $row = $rows[$ideapad->id];
        $this->assertSame('alternatif', $row['status']);
        $this->assertFalse($row['details']['full_match']);

        // Ryzen 3 (tier 1) di bawah minimum i5 (tier 2) -> gagal boolean.
        $unmetText = implode(' ', $row['unmet']);
        $this->assertStringContainsString('di bawah minimum Intel Core i5', $unmetText);
        $this->assertStringContainsString('di bawah minimum 16 GB', $unmetText);

        // 512 GB memenuhi -> masuk daftar terpenuhi.
        $metText = implode(' ', $row['matches']);
        $this->assertStringContainsString('Penyimpanan terpenuhi (512 GB', $metText);

        // Tidak ada komponen skor sama sekali.
        $this->assertArrayNotHasKey('score', $row);
        $this->assertStringNotContainsString('%', $unmetText.$metText);
    }

    public function test_vivobook_reports_actual_ram_capacity_in_unmet(): void
    {
        $session = $this->makeSession([
            'budget_range' => '< 10000000',
            'ram_gb' => '16',
            'usage' => 'programming',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $vivobook = LaptopSpec::where('model', 'VivoBook 14 A416')->firstOrFail();
        $unmetText = implode(' ', $rows[$vivobook->id]['unmet']);
        $this->assertStringContainsString('RAM 4 GB di bawah minimum 16 GB', $unmetText);
    }

    public function test_rule_requirements_are_traceable_to_knowledge_base(): void
    {
        $session = $this->makeSession([
            'budget_range' => '10000000 - 15000000',
            'ram_gb' => '8',
            'usage' => 'programming',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $thinkpad = LaptopSpec::where('model', 'ThinkPad E14')->firstOrFail();
        $requirements = $rows[$thinkpad->id]['details']['requirements'];

        $ruleReq = collect($requirements)->firstWhere('source', 'rule:Programming Laptop');
        $this->assertNotNull($ruleReq, 'Syarat RAM >= 16 dari rule Programming harus ikut dievaluasi');
        $this->assertSame('16 GB', $ruleReq['required']);
        $this->assertTrue($ruleReq['passed']);

        $inputReq = collect($requirements)->firstWhere('source', 'input');
        $this->assertNotNull($inputReq);
        $this->assertSame('pilihan Anda', $inputReq['source_label']);

        // Usage content-creation memakai rule-nya sendiri.
        $cc = $this->makeSession(['budget_range' => '10000000 - 15000000', 'usage' => 'content-creation']);
        $this->service->infer($cc);
        $ccRows = $this->service->generateRecommendations($cc);
        $sources = collect($ccRows[$thinkpad->id]['details']['requirements'])->pluck('source')->all();
        $this->assertContains('rule:Content Creation Laptop', $sources);
    }

    public function test_kuliah_reports_limitation_instead_of_invented_requirements(): void
    {
        $session = $this->makeSession([
            'budget_range' => '< 10000000',
            'ram_gb' => '4',
            'usage' => 'kuliah',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        // Rule kuliah tidak memuat syarat atribut laptop -> tidak boleh
        // ada syarat processor/gaming/portable yang dikarang.
        foreach ($rows as $row) {
            $sources = array_column($row['details']['requirements'], 'source');
            $this->assertEmpty(array_filter($sources, fn ($s) => str_starts_with((string) $s, 'rule:')));
            $this->assertNotEmpty($row['details']['limitations']);
            $this->assertStringContainsString('kuliah', $row['details']['limitations'][0]);
            $this->assertSame('sesuai', $row['status']);
        }
    }

    public function test_budget_gate_accepts_operator_and_plain_number_variants(): void
    {
        $plain = $this->makeSession(['usage' => 'kuliah', 'budget_range' => '10000000']);
        $rows = $this->service->generateRecommendations($plain);
        foreach ($rows as $row) {
            $this->assertLessThanOrEqual(10000000, (float) $row['details']['price']);
        }

        $lte = $this->makeSession(['usage' => 'kuliah', 'budget_range' => '<= 8000000']);
        $rowsLte = $this->service->generateRecommendations($lte);
        $this->assertCount(2, $rowsLte, 'Hanya VivoBook (6.5jt) dan Aspire (7.5jt) di bawah 8jt');
        foreach ($rowsLte as $row) {
            $this->assertLessThanOrEqual(8000000, (float) $row['details']['price']);
        }
    }

    public function test_saved_rows_have_null_score_and_rule_based_reasons(): void
    {
        $session = $this->makeSession([
            'budget_range' => '10000000 - 15000000',
            'ram_gb' => '8',
            'usage' => 'programming',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);
        $this->service->saveRecommendations($session, $rows);

        $stored = DB::table('recommendations')->where('diagnostic_session_id', $session->id)->orderBy('rank')->get();
        $this->assertCount(3, $stored);

        $fullSeen = false;
        $altSeen = false;
        foreach ($stored as $rec) {
            // Tidak ada skor pengganti: NULL, bukan 0 dan bukan 100.
            $this->assertNull($rec->match_score);
            $this->assertLessThanOrEqual(255, mb_strlen($rec->match_reason));

            $details = json_decode($rec->match_details, true);
            $this->assertContains($details['status'], ['sesuai', 'alternatif']);
            $fullSeen = $fullSeen || $details['status'] === 'sesuai';
            $altSeen = $altSeen || $details['status'] === 'alternatif';
        }

        $this->assertTrue($fullSeen, 'ThinkPad 16GB harus kelompok sesuai');
        $this->assertTrue($altSeen, 'Swift/ZenBook 8GB harus kelompok alternatif');
    }

    public function test_new_diagnosis_serialization_contains_no_percentages(): void
    {
        $session = $this->makeSession([
            'budget_range' => '< 10000000',
            'processor' => 'Intel Core i5',
            'ram_gb' => '16',
            'storage_gb' => '512',
            'usage' => 'programming',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);
        $this->service->saveRecommendations($session, $rows);

        $json = $session->load('recommendations')->recommendations->toJson();
        $this->assertStringNotContainsString('%', $json);
        $this->assertSame([], $session->recommendations()->whereNotNull('match_score')->get()->all());
    }

    public function test_legacy_diagnosis_rows_remain_readable_and_untouched(): void
    {
        $user = User::factory()->create();
        $legacy = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
            'score' => 80,
        ]);
        $ideapad = LaptopSpec::where('model', 'IdeaPad Slim 3')->firstOrFail();
        DB::table('recommendations')->insert([
            'diagnostic_session_id' => $legacy->id,
            'laptop_spec_id' => $ideapad->id,
            'rank' => 1,
            'match_reason' => 'Lama: skor bobot',
            'match_score' => 80.00,
            'match_details' => json_encode(['score' => 80, 'full_match' => true]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Halaman hasil lama: skor tetap bisa dibaca, flag derived jalan.
        $response = $this->actingAs($user)->get(route('diagnostic-sessions.show', $legacy));
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('DiagnosticSession/Show')
            ->where('recommendations.0.match_score', '80.00')
            ->where('hasFullMatch', true)
            ->where('isCompromise', false)
        );

        // Diagnosis baru tidak mengubah data lama.
        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'budget_range' => '10000000 - 15000000',
                'ram_gb' => '8',
                'usage' => 'kuliah',
            ],
        ]);

        $this->assertDatabaseHas('diagnostic_sessions', ['id' => $legacy->id, 'score' => 80]);
        $legacyRec = DB::table('recommendations')->where('diagnostic_session_id', $legacy->id)->first();
        // Format tampilan ('80.00' via cast decimal) bergantung driver DB;
        // yang penting nilai lama utuh dan tidak di-mass-update.
        $this->assertEqualsWithDelta(80.0, (float) $legacyRec->match_score, 0.001);

        $newSession = DiagnosticSession::where('user_id', $user->id)->where('id', '!=', $legacy->id)->firstOrFail();
        $this->assertNull($newSession->score);
        $this->assertSame(0, DB::table('recommendations')->where('diagnostic_session_id', $newSession->id)->whereNotNull('match_score')->count());
    }

    public function test_migration_accepts_null_match_score_directly(): void
    {
        $user = User::factory()->create();
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
        ]);
        $specs = LaptopSpec::orderBy('id')->take(2)->get();
        $this->assertCount(2, $specs);

        DB::table('recommendations')->insert([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $specs[0]->id,
            'rank' => 1,
            'match_reason' => 'Null score langsung',
            'match_score' => null,
            'match_details' => json_encode(['status' => 'sesuai']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('recommendations')->where('diagnostic_session_id', $session->id)->first();
        $this->assertNull($row->match_score);

        // Laptop lain + rank lain -> boleh (unique masih sehat).
        DB::table('recommendations')->insert([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $specs[1]->id,
            'rank' => 2,
            'match_reason' => 'Kandidat kedua',
            'match_score' => null,
            'match_details' => json_encode(['status' => 'alternatif']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Laptop duplikat -> unique(session, laptop) tetap ditegakkan
        // setelah rebuild SQLite pada migration 000008.
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('recommendations')->insert([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $specs[0]->id,
            'rank' => 3,
            'match_reason' => 'Pelanggaran unique laptop',
            'match_score' => null,
            'match_details' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_inference_still_forward_chaining(): void
    {
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'budget_range' => '< 10000000',
            'brand' => 'ASUS',
        ]);
        $result = $this->service->infer($session);

        $this->assertSame('budget_student', $result['final_facts']['laptop_category']);
        $this->assertSame('ASUS', $result['final_facts']['brand_preference']);
        $this->assertNotEmpty($result['inference_log']);
        $names = array_column($result['inference_log'], 'rule_name');
        $this->assertContains('Budget Student Laptop', $names);
    }
}
