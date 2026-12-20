<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Models\User;
use App\Services\ForwardChainingService;
use Database\Seeders\LaptopDataSeeder;
use Database\Seeders\RuleDataSeeder;
use Database\Seeders\SpecificationRuleSeeder;
use Illuminate\Database\QueryException;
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
        $this->seed(LaptopDataSeeder::class);
        $this->seed(RuleDataSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);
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

    private function makeRule(string $name, array $conditions, array $conclusions): Rule
    {
        $rule = Rule::create([
            'name' => $name,
            'priority' => 1000,
            'is_active' => true,
            'activation' => 'once',
        ]);

        foreach ($conditions as [$factKey, $operator, $expectedValue]) {
            RuleCondition::create([
                'rule_id' => $rule->id,
                'fact_key' => $factKey,
                'operator' => $operator,
                'expected_value' => $expectedValue,
            ]);
        }

        foreach ($conclusions as [$conclusionCode, $value]) {
            RuleConclusion::create([
                'rule_id' => $rule->id,
                'conclusion_code' => $conclusionCode,
                'conclusion_value' => $value,
            ]);
        }

        return $rule;
    }

    public function test_purpose_requirements_do_not_promote_conditions_from_rules_that_did_not_fire(): void
    {
        $triggeredRule = $this->makeRule('Matching usage and intensity', [
            ['usage', 'equals', 'programming'],
            ['usage_intensity', 'equals', 'ringan'],
        ], [['rec_storage_gb', 512]]);
        $wrongApplicationRule = $this->makeRule('Wrong application', [
            ['usage', 'equals', 'programming'],
            ['application', 'contains_all', ['android-studio']],
            ['ram_gb', 'greater_than_or_equal', 16],
        ], [['unrelated_conclusion', 'yes']]);
        $wrongIntensityRule = $this->makeRule('Wrong intensity', [
            ['usage', 'equals', 'programming'],
            ['usage_intensity', 'equals', 'berat'],
            ['processor', 'equals', 'Intel Core i7'],
        ], [['other_conclusion', 'yes']]);

        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => ['vscode'],
            'usage_intensity' => 'ringan',
            'budget_range' => '> 15000000',
        ]);
        $inference = $this->service->infer($session);
        $recommendations = $this->service->generateRecommendations($session);

        $this->assertContains($triggeredRule->id, $inference['matched_rule_ids']);
        $this->assertNotContains($wrongApplicationRule->id, $inference['matched_rule_ids']);
        $this->assertNotContains($wrongIntensityRule->id, $inference['matched_rule_ids']);

        foreach ($recommendations as $recommendation) {
            $sources = array_column($recommendation['details']['requirements'], 'source');
            $this->assertNotContains('rule:Wrong application', $sources);
            $this->assertNotContains('rule:Wrong intensity', $sources);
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
            ->has('forwardChainingExplanations', 0)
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
        $this->expectException(QueryException::class);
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

    /**
     * Katalog laptop menggunakan kesimpulan spesifikasi hasil inferensi (rec_*).
     * Processor/RAM/storage/GPU dibanding batas hasil inferensi.
     * Input pengguna lama (ram_gb, processor) yang tidak cocok mengalah
     * terhadap hasil inferensi — bukan menggantikan secara diam-diam.
     * Laptop tanpa rec yang terpicu tidak mengklaim pencocokan palsu.
     */
    public function test_inference_specs_become_catalog_requirements(): void
    {
        // Skenario: programming berat + grafis tinggi → rec:
        // rec_processor=kelas-menengah, rec_ram_gb=16, rec_gpu=dedicated.
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => 'android-studio',
            'usage_intensity' => 'berat',
            'graphics_need' => 'tinggi',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
            // Catatan: input ram_gb=8 TIDAK dipakai karena rec_ram_gb=16
            // adalah sumber utama. Jangan sampai input menggantikan inferensi.
        ]);
        $this->service->infer($session);

        $rec = $session->inference_result['final_facts'];
        $this->assertSame('kelas-menengah', $rec['rec_processor']);
        $this->assertSame('16', $rec['rec_ram_gb']);
        $this->assertSame('dedicated', $rec['rec_gpu']);

        $rows = $this->service->generateRecommendations($session);
        $this->assertNotEmpty($rows);

        // ASUS ROG (24jt): Ryzen5(tier2=menengah✔) RAM16(≥16✔) RTX3050(dedicated✔)
        // → Memenuhi seluruh persyaratan inferensi.
        $rog = LaptopSpec::where('model', 'ROG Zephyrus G14')->firstOrFail();
        $this->assertArrayHasKey($rog->id, $rows);
        $rogRow = $rows[$rog->id];
        $this->assertSame('sesuai', $rogRow['status']);
        $sources = array_column($rogRow['details']['requirements'], 'source');
        $this->assertContains('inference', $sources);
        $this->assertStringContainsString('inference', implode(' ', $sources));

        // ASUS TUF (18.5jt): i7(tier3≥menengah✔) RAM16(✔) RTX3050(dedicated✔)
        // → Sesuai juga.
        $tuf = LaptopSpec::where('model', 'TUF Gaming A15')->firstOrFail();
        $this->assertSame('sesuai', $rows[$tuf->id]['status']);

        // ThinkPad X1 (28jt): i7(tier3≥menengah✔) RAM32(✔) tapi Intel Iris(integrated✗)
        // → Gagal GPU → alternatif.
        $x1 = LaptopSpec::where('model', 'ThinkPad X1 Carbon')->firstOrFail();
        $x1Row = $rows[$x1->id] ?? null;
        if ($x1Row !== null) {
            $this->assertSame('alternatif', $x1Row['status']);
        }

        // Tidak ada laptop tanpa rec_ terpicu yang mengklaim spesifikasi terpenuhi
        // padahal basis pengetahuan tidak menyimpulkan spesifikasi.
        foreach ($rows as $row) {
            $sources = $row['details']['requirements'] ?? [];
            $hasInference = false;
            foreach ($sources as $req) {
                if (($req['source'] ?? '') === 'inference') {
                    $hasInference = true;
                    break;
                }
            }
            // Setiap baris punya persyaratan inference atau keterbatasan.
            $hasLimitations = ! empty($row['details']['limitations'] ?? []);
            $this->assertTrue(
                $hasInference || $hasLimitations,
                'Kandidat tanpa spesifikasi hasil inferensi harus ada keterbatasan'
            );
        }
    }

    /**
     * Tanpa rec_* (sesi lama): perilaku katalog historis tetap utuh.
     * Persyaratan dari input dan rule lama, bukan inferensi baru.
     */
    public function test_no_rec_falls_back_to_input_and_rule_requirements(): void
    {
        $session = $this->makeSession([
            'usage' => 'programming',
            // TIDAK ada usage_intensity → tidak ada rec_ dari SpecificationRuleSeeder
            'budget_range' => '10000000 - 15000000',
            'ram_gb' => '8',
            'processor' => 'Intel Core i5',
        ]);
        $this->service->infer($session);

        $rec = $session->inference_result['final_facts'];
        $this->assertArrayNotHasKey('rec_processor', $rec);
        $this->assertArrayNotHasKey('rec_ram_gb', $rec);
        $this->assertArrayNotHasKey('rec_gpu', $rec);

        $rows = $this->service->generateRecommendations($session);
        $sources = array_column(
            $rows[array_key_first($rows)]['details']['requirements'] ?? [],
            'source'
        );
        // Tanpa rec_: sumber utama adalah input, bukan inference.
        $this->assertNotContains('inference', $sources);
        $this->assertContains('input', $sources);
    }
}
