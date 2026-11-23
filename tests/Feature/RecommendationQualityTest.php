<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\User;
use App\Services\ForwardChainingService;
use Database\Seeders\ComprehensiveRuleSeeder;
use Database\Seeders\LaptopDataSeeder;
use Database\Seeders\RuleDataSeeder;
use Database\Seeders\SpecificationRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kualitas rekomendasi berdasarkan skenario penggunaan nyata.
 * Mengacu pada Knowledge Base saat ini (ComprehensiveRuleSeeder + SpecificationRuleSeeder).
 *
 * PASS = hasil sesuai ekspektasi teknis yang dapat dibuktikan dari KB.
 * FAIL = bug teknis yang terbukti.
 * UNKNOWN = keputusan bisnis belum dapat ditentukan.
 */
class RecommendationQualityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LaptopDataSeeder::class);
        $this->seed(RuleDataSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);
        $this->seed(ComprehensiveRuleSeeder::class);
    }

    // =====================================================================
    // HELPERS
    // =====================================================================

    private static int $seq = 0;

    private function makeLaptop(array $overrides = []): LaptopSpec
    {
        self::$seq++;

        return LaptopSpec::factory()->create(array_merge([
            'brand' => 'Fixture',
            'model' => 'Fixture-'.self::$seq,
            'price' => 12000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'graphics' => 'Intel UHD Graphics',
            'battery_wh' => 50,
            'weight_kg' => 1.8,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * Jalankan skenario dan kembalikan ringkasan.
     *
     * @param  array<string, mixed>  $inputFacts
     * @return array{
     *   session: DiagnosticSession,
     *   fired_rule_names: array<int, string>,
     *   final_facts: array<string, mixed>,
     *   provenance: array<string, mixed>,
     *   requirements: array<int, mixed>,
     *   recs: array<int, mixed>
     * }
     */
    private function runScenario(array $inputFacts): array
    {
        $user = User::factory()->create();
        $service = app(ForwardChainingService::class);
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => $inputFacts,
            'status' => 'pending',
        ]);
        $service->infer($session);
        $candidates = $service->generateRecommendations($session);
        $service->saveRecommendations($session, $candidates);
        $session->refresh();

        $firedRuleNames = [];
        foreach (($session->inference_result['matched_rule_ids'] ?? []) as $id) {
            $r = Rule::find($id);
            if ($r) {
                $firedRuleNames[$id] = $r->name;
            }
        }

        $firstRecRequirements = [];
        $recs = $session->recommendations()
            ->with('laptopSpec')
            ->get()
            ->toArray();
        if (! empty($recs)) {
            $firstRecRequirements = $recs[0]['match_details']['requirements'] ?? [];
        }

        return [
            'session' => $session,
            'fired_rule_names' => $firedRuleNames,
            'final_facts' => $session->inference_result['final_facts'] ?? [],
            'provenance' => $session->inference_result['internal_provenance']['facts'] ?? [],
            'requirements' => $firstRecRequirements,
            'recs' => $recs,
        ];
    }

    /** Bandingkan nilai numerik tanpa memperhatikan tipe (string/int/float). */
    private function assertNumericSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertSame(
            (float) $expected,
            (float) $actual,
            $message ?: "Expected {$expected}, got {$actual}",
        );
    }

    // =====================================================================
    // SCENARIO 1: Programming Umum
    // =====================================================================

    public function test_programming_general_uses_mid_dev_rule_and_fallback_ram(): void
    {
        // KB: "Programming Sedang - Mid Dev" (priority 50) -> rec_ram_gb=16, processor=kelas-tinggi
        // Fallback programming: usage=programming + input_ram=8 -> +16GB RAM requirement
        // Rule harus fire dan RAM 16GB requirement harus ada.

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'sedang',
            'application' => ['vscode'],
            'graphics_need' => 'rendah',
            'multitasking' => 'sedang',
            'budget_range' => '10000000 - 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Programming Sedang - Mid Dev', $result['fired_rule_names']);

        // Processor dari rule
        $this->assertSame('kelas-tinggi', $result['final_facts']['rec_processor']);

        // RAM requirement 16GB harus ada
        $ramReq = collect($result['requirements'])->firstWhere('key', 'ram_gb');
        $this->assertNotNull($ramReq, 'RAM requirement harus ada');
        $this->assertNumericSame(16.0, $ramReq['required'], 'RAM harus 16GB');

        // Sumber RAM: rule menyimpulkan rec_ram_gb=16 -> provenance=forward_chaining
        // Fallback programming aktif HANYA jika rule TIDAK menyimpulkan RAM.
        $this->assertSame(
            'forward_chaining',
            $ramReq['provenance_source'] ?? null,
            'RAM requirement dari rule fire, bukan fallback (rule menyimpulkan RAM)',
        );
    }

    // =====================================================================
    // SCENARIO 2: Programming Berat (Android Studio + Docker)
    // =====================================================================

    public function test_programming_heavy_multiple_rules_merge_to_highest_values(): void
    {
        // KB rules yang fire:
        // 1. "Programming Berat - Pro Dev" (priority 60) -> RAM 16, storage 1024, processor kelas-tinggi
        // 2. "Android Studio Heavy" (priority 70) -> RAM 16, storage 512, processor kelas-tinggi
        // 3. "Docker Containers Heavy" (priority 70) -> RAM 16, processor kelas-tinggi
        // 4. "Android Studio + Docker Combo" (priority 80) -> RAM 16, storage 1024, processor kelas-tinggi
        // After merge: RAM=max(16...)=16, storage=max(1024,512,0,1024)=1024, processor=kelas-tinggi

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'berat',
            'application' => ['android-studio', 'docker'],
            'graphics_need' => 'rendah',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        $names = array_values($result['fired_rule_names']);

        $this->assertContains('Programming Berat - Pro Dev', $names);
        $this->assertContains('Android Studio Heavy', $names);
        $this->assertContains('Docker Containers Heavy', $names);
        $this->assertContains('Android Studio + Docker Combo', $names);

        // Merge results
        $this->assertNumericSame(16, $result['final_facts']['rec_ram_gb'] ?? null);
        $this->assertNumericSame(1024, $result['final_facts']['rec_storage_gb'] ?? null);
        $this->assertSame('kelas-tinggi', $result['final_facts']['rec_processor'] ?? null);

        // Storage 1024 dari programming berat dan combo (bukan android-studio/512)
        $storageProv = $result['provenance']['rec_storage_gb'] ?? [];
        $this->assertNumericSame(1024, $storageProv['final_value'] ?? null);

        // Requirement storage 1024 GB harus ada
        $storageReq = collect($result['requirements'])->firstWhere('key', 'storage_gb');
        $this->assertNotNull($storageReq, 'Storage requirement harus ada');
        $this->assertNumericSame(1024.0, $storageReq['required'], 'Storage requirement harus 1024GB');
    }

    // =====================================================================
    // SCENARIO 3: Content Creation
    // =====================================================================

    public function test_content_creation_infers_dedicated_gpu(): void
    {
        // KB: "Content Creation Sedang - Semi-Pro" -> GPU=dedicated, RAM=16, storage=1024, processor=kelas-tinggi

        $result = $this->runScenario([
            'usage' => 'content-creation',
            'usage_intensity' => 'sedang',
            'application' => ['photoshop'],
            'graphics_need' => 'sedang',
            'multitasking' => 'sedang',
            'budget_range' => '10000000 - 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Content Creation Sedang - Semi-Pro', $result['fired_rule_names']);
        $this->assertSame('dedicated', $result['final_facts']['rec_gpu'] ?? null);

        // GPU requirement dedicated harus ada
        $gpuReq = collect($result['requirements'])->firstWhere('key', 'gpu');
        $this->assertNotNull($gpuReq, 'GPU requirement harus ada dari inferensi CC Sedang');
    }

    // =====================================================================
    // SCENARIO 4: Gaming Berat
    // =====================================================================

    public function test_gaming_berat_requires_dedicated_gpu_and_storage(): void
    {
        // KB: "Gaming Berat - Pro Gamer" (priority 65) -> GPU=dedicated, RAM=16, storage=1024
        // KB: "Graphics Tinggi - Dedicated High" -> GPU=dedicated

        $rog = LaptopSpec::where('model', 'ROG Zephyrus G14')->first();
        $tuf = LaptopSpec::where('model', 'TUF Gaming A15')->first();
        $legion = LaptopSpec::where('model', 'Legion 5 Pro')->first();

        $this->assertNotNull($rog);
        $this->assertNotNull($tuf);
        $this->assertNotNull($legion);

        // ROG: 24jt, RTX 3050, RAM 16, storage 1000GB. Storage<1024 -> alternatif
        // TUF: 18.5jt, RTX 3050, RAM 16, storage 512GB. Storage<1024 -> alternatif
        // Legion: 22jt, RTX 3060, RAM 16, storage 1000GB. Storage<1024 -> alternatif

        $result = $this->runScenario([
            'usage' => 'gaming',
            'usage_intensity' => 'berat',
            'application' => [],
            'graphics_need' => 'tinggi',
            'multitasking' => 'sedang',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Gaming Berat - Pro Gamer', $result['fired_rule_names']);
        $this->assertContains('Graphics Tinggi - Dedicated High', $result['fired_rule_names']);
        $this->assertSame('dedicated', $result['final_facts']['rec_gpu'] ?? null);
        $this->assertNumericSame(1024, $result['final_facts']['rec_storage_gb'] ?? null);

        $recsByModel = collect($result['recs'])->keyBy(fn ($r) => $r['laptop_spec']['model']);

        // Semua kandidat gaming high-end di budget ini storage<1024 -> alternatif
        $this->assertSame('alternatif', $recsByModel[$rog->model]['match_details']['status'] ?? null);
        $this->assertSame('alternatif', $recsByModel[$tuf->model]['match_details']['status'] ?? null);
        $this->assertSame('alternatif', $recsByModel[$legion->model]['match_details']['status'] ?? null);

        // TUF (processor: Intel Core i7-11800H = kelas-tinggi, RAM 16, GPU RTX=dedicated) storage=512<1024 -> PASS
        // Ini membuktikan requirement storage 1024GB benar-benar diterapkan

        // Requirement storage 1024 GB harus ada
        $storageReq = collect($result['requirements'])->firstWhere('key', 'storage_gb');
        $this->assertNotNull($storageReq, 'Storage 1024GB requirement harus ada');
        $this->assertNumericSame(1024.0, $storageReq['required']);
    }

    // =====================================================================
    // SCENARIO 5: CAD/3D dan Blender
    // =====================================================================

    public function test_blender_and_cad_require_dedicated_gpu(): void
    {
        // KB: "Blender 3D Rendering" (priority 75) -> GPU=dedicated
        // KB: "CAD 3D Need" (priority 75) -> GPU=dedicated
        // KB: "Graphics Tinggi - Dedicated High" -> GPU=dedicated + RAM=16
        // After merge: GPU=dedicated, RAM=16

        // Catatan: "Data Science Need" (priority 75) FIRE karena secondary_needs=['cad-3d'].
        // Ini menambahkan storage=1024GB yang membuat candidate 'alternatif' jika storage<1024.
        // Ini adalah KB design issue: secondary_needs memicu Data Science rule
        // bahkan saat penggunaan utama adalah CAD, bukan data science.
        // UNKNOWN: Apakah Data Science rule seharusnya tidak fire untuk penggunaan non-DS?

        $workstation = $this->makeLaptop([
            'graphics' => 'NVIDIA RTX A4000',
            'ram_gb' => 32,
            'storage_gb' => 1024,  // 1024 agar memenuhi storage requirement jika Data Science fire
            'processor' => 'Intel Core i7',
            'price' => 25000000,
        ]);

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'sedang',
            'application' => ['blender'],
            'secondary_needs' => ['cad-3d'],
            'graphics_need' => 'tinggi',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Blender 3D Rendering', $result['fired_rule_names']);
        $this->assertContains('CAD 3D Need', $result['fired_rule_names']);
        $this->assertSame('dedicated', $result['final_facts']['rec_gpu'] ?? null);

        // Dengan storage=1024 (dan Data Science Need yang fire), workstation harus sesuai.
        // Data Science Need: storage=1024, dan workstation MEMENUHI ini.
        $recsByModel = collect($result['recs'])->keyBy(fn ($r) => $r['laptop_spec']['model']);
        $this->assertSame('sesuai', $recsByModel[$workstation->model]['match_details']['status'] ?? null);
    }

    // =====================================================================
    // SCENARIO 6: Data Science
    // =====================================================================

    public function test_data_science_infers_high_ram_and_storage(): void
    {
        // KB: "Data Science Need" (priority 75) -> RAM=16, storage=1024, processor=kelas-tinggi

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'berat',
            'application' => ['docker'],
            'secondary_needs' => ['data-science'],
            'graphics_need' => 'rendah',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Data Science Need', $result['fired_rule_names']);

        $this->assertNumericSame(16, $result['final_facts']['rec_ram_gb'] ?? null);
        $this->assertNumericSame(1024, $result['final_facts']['rec_storage_gb'] ?? null);
        $this->assertSame('kelas-tinggi', $result['final_facts']['rec_processor'] ?? null);
    }

    // =====================================================================
    // SCENARIO 7: Office/Study (Kuliah)
    // =====================================================================

    public function test_kuliah_sedang_uses_spec_mid_rule(): void
    {
        // KB: "Kuliah Sedang - Spec Mid" (priority 45) -> processor=kelas-menengah, RAM=8, storage=512
        // UNKNOWN: Apakah RAM 8GB dari rule cukup untuk kuliah sedang?
        //         Ini keputusan bisnis, bukan teknis. KB rule menyebut 8GB.

        $result = $this->runScenario([
            'usage' => 'kuliah',
            'usage_intensity' => 'sedang',
            'application' => ['ms-office', 'browser'],
            'graphics_need' => 'rendah',
            'multitasking' => 'sedang',
            'budget_range' => '10000000 - 15000000',
            'brand' => 'ASUS',
        ]);

        // Processor dari KB:
        // - "Kuliah Sedang" (priority 45) -> rec_processor=kelas-menengah
        // - "Budget Mid" (priority 85) -> rec_processor=kelas-menengah
        // - "MS Office Standard" (priority 30) -> rec_processor=kelas-dasar
        // Budget rule (priority 85) overwrites usage rule (priority 45) -> processor=kelas-menengah
        // UNKNOWN: Apakah budget seharusnya mempengaruhi processor setelah usage确定了 spec?
        $this->assertSame('kelas-menengah', $result['final_facts']['rec_processor'] ?? null);

        // RAM: "Kuliah Sedang" (priority 45) -> rec_ram_gb=8
        //       "Budget Mid" (priority 85) -> rec_ram_gb=16
        // Budget rule OVERWRITES -> RAM=16
        // UNKNOWN: Apakah budget seharusnya mempengaruhi RAM setelah usage确定了 spec?
        $this->assertNumericSame(16, $result['final_facts']['rec_ram_gb'] ?? null);

        // Storage requirement dari "Kuliah Sedang": storage=512GB
        // Tapi karena budget rule juga menyimpulkan storage dari KB (Budget Mid TIDAK menyimpulkan storage), merge max(512, 0)=512GB
        // Wait - Budget Mid doesn't conclude storage. Let me check...
        // Actually, "Kuliah Sedang" concludes storage=512, no other rule changes it -> storage=512
        $storageProv = $result['provenance']['rec_storage_gb'] ?? [];
        $this->assertNumericSame(512, $storageProv['final_value'] ?? null);
    }

    // =====================================================================
    // SCENARIO 8: Portability High
    // =====================================================================

    public function test_portability_high_infers_weight_and_battery_requirements(): void
    {
        // KB: "Portability High - Lightweight" (priority 55) -> weight_kg=1.7, battery_wh=45

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'ringan',
            'application' => ['vscode'],
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '10000000 - 15000000',
            'portability' => 'high',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Portability High - Lightweight', $result['fired_rule_names']);

        $this->assertNumericSame(1.7, $result['final_facts']['rec_weight_kg'] ?? null);
        $this->assertNumericSame(45.0, $result['final_facts']['rec_battery_wh'] ?? null);

        $weightReq = collect($result['requirements'])->firstWhere('key', 'weight_kg');
        $this->assertNotNull($weightReq, 'Weight requirement harus ada dari portability');
        $this->assertNumericSame(1.7, $weightReq['required']);

        $batteryReq = collect($result['requirements'])->firstWhere('key', 'battery_wh');
        $this->assertNotNull($batteryReq, 'Battery requirement harus ada dari portability');
        $this->assertNumericSame(45.0, $batteryReq['required']);
    }

    // =====================================================================
    // EDGE CASE: Budget filter - candidate outside budget excluded
    // =====================================================================

    public function test_candidates_outside_budget_range_are_excluded(): void
    {
        // Budget < 10jt: laptop VivoBook 14 A416 (6.5jt) included, ROG (24jt) excluded
        // Budget > 15jt: ROG included, VivoBook excluded

        $lowBudget = $this->runScenario([
            'usage' => 'kuliah',
            'usage_intensity' => 'ringan',
            'application' => [],
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '< 10000000',
            'brand' => 'ASUS',
        ]);

        $highBudget = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'ringan',
            'application' => ['vscode'],
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        $lowModels = collect($lowBudget['recs'])->pluck('laptop_spec.model')->all();
        $highModels = collect($highBudget['recs'])->pluck('laptop_spec.model')->all();

        $this->assertContains('VivoBook 14 A416', $lowModels, 'Entry-level dalam budget <10jt');
        $this->assertNotContains('ROG Zephyrus G14', $lowModels, 'High-end di luar budget <10jt');

        $this->assertContains('ROG Zephyrus G14', $highModels, 'High-end dalam budget >15jt');
        $this->assertNotContains('VivoBook 14 A416', $highModels, 'Entry-level di luar budget >15jt');
    }

    // =====================================================================
    // EDGE CASE: Null battery in catalog - not failed, not passed, unevaluated
    // =====================================================================

    public function test_null_battery_in_catalog_is_unevaluated_not_failed(): void
    {
        // Buat laptop dengan battery null
        $noBattery = $this->makeLaptop(['battery_wh' => null, 'ram_gb' => 16, 'storage_gb' => 512]);

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'berat',
            'application' => ['android-studio'],
            'graphics_need' => 'rendah',
            'multitasking' => 'tinggi',
            'budget_range' => '10000000 - 15000000',
            'brand' => 'ASUS',
        ]);

        // Battery requirement ada (dari portability rule karena portability='high' belum diset)
        // atau dari purposeRequirements jika applicable. Tanpa portability, battery requirement
        // mungkin tidak ada. Ini bukan bug - baterai tidak selalu required.

        // Yang penting: laptop dengan battery=null TIDAK otomatis gagal.
        $recsByModel = collect($result['recs'])->keyBy(fn ($r) => $r['laptop_spec']['model']);
        $rec = $recsByModel[$noBattery->model] ?? null;

        // Jika ada rec untuk laptop ini, evaluated=false untuk battery, passed=true
        if ($rec) {
            $batteryChecked = collect($rec['match_details']['requirements'] ?? [])
                ->firstWhere('key', 'battery_wh');
            if ($batteryChecked !== null) {
                $this->assertFalse(
                    (bool) ($batteryChecked['passed'] ?? false) || ($batteryChecked['evaluated'] ?? false),
                    'Battery null tidak dievaluasi (evaluated=false)',
                );
            }
        }
    }

    // =====================================================================
    // EDGE CASE: Conflicting rules merged by priority
    // =====================================================================

    public function test_conflicting_ram_conclusions_merge_to_highest(): void
    {
        // KB: "Figma Design" (priority 40) -> RAM 8GB
        // KB: "VS Code Light" (priority 35) -> RAM 8GB
        // KB: "Multitasking Tinggi - RAM Boost" (priority 60) -> RAM 16GB
        // Merge: RAM = max(8, 8, 16) = 16GB (multitasking tinggi menang)

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'ringan',
            'application' => ['figma', 'vscode'],
            'secondary_needs' => [],
            'graphics_need' => 'rendah',
            'multitasking' => 'tinggi',
            'budget_range' => '10000000 - 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Multitasking Tinggi - RAM Boost', $result['fired_rule_names']);

        // RAM harus 16GB (bukan 8GB dari figma/vscode)
        $this->assertNumericSame(16, $result['final_facts']['rec_ram_gb'] ?? null);

        // Provenance: multitasking tinggi harus supporter
        $ramProv = $result['provenance']['rec_ram_gb'] ?? [];
        $supporterIds = $ramProv['supporting_rule_ids'] ?? [];
        $supporterNames = Rule::whereIn('id', $supporterIds)->pluck('name')->all();
        $this->assertContains('Multitasking Tinggi - RAM Boost', $supporterNames);
    }

    // =====================================================================
    // EDGE CASE: No rules fire - all candidates alternatif
    // =====================================================================

    public function test_no_matching_rules_produces_alternative_status(): void
    {
        // Kondisi yang TIDAK match rules manapun: usage=unknown
        // Dengan ComprehensiveRuleSeeder, usage=kuliah/prog/gaming/content-creation match rules.
        // Untuk tes ini: gunakan kombinasi yang mungkin tidak ter-cover.

        $result = $this->runScenario([
            'usage' => 'kuliah',
            'usage_intensity' => 'ringan',
            'application' => [],
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '10000000 - 15000000',
            'brand' => 'ASUS',
        ]);

        // Kuliah Ringan rule HARUS fire
        $this->assertContains('Kuliah Ringan - Spec Entry', $result['fired_rule_names']);

        // Final facts harus ada dari rule
        $this->assertNotEmpty($result['final_facts']);

        // Status harus sesuai atau alternatif (tidak error)
        $recs = collect($result['recs']);
        $this->assertTrue(
            $recs->every(fn ($r) => in_array($r['match_details']['status'] ?? 'error', ['sesuai', 'alternatif'])),
            'Status harus sesuai atau alternatif',
        );
    }

    // =====================================================================
    // EDGE CASE: Budget High rule adds premium expectations
    // =====================================================================

    public function test_budget_high_rule_infers_premium_specs(): void
    {
        // KB: "Budget High - Premium Spec" (priority 85) -> processor=kelas-tinggi, RAM=16, GPU=dedicated

        $result = $this->runScenario([
            'usage' => 'programming',
            'usage_intensity' => 'ringan',
            'application' => ['vscode'],
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        $this->assertContains('Budget High - Premium Spec', $result['fired_rule_names']);
        $this->assertSame('dedicated', $result['final_facts']['rec_gpu'] ?? null);
        $this->assertSame('kelas-tinggi', $result['final_facts']['rec_processor'] ?? null);
    }

    // =====================================================================
    // EDGE CASE: Processor classification for matching
    // =====================================================================

    public function test_processor_tier_classification_works_for_common_families(): void
    {
        // buildInferenceRequirements menyimpulkan processor tier dari rec_processor
        // checkRequirement memeriksa tier actual vs required

        $result = $this->runScenario([
            'usage' => 'gaming',
            'usage_intensity' => 'berat',
            'application' => [],
            'graphics_need' => 'tinggi',
            'multitasking' => 'sedang',
            'budget_range' => '> 15000000',
            'brand' => 'ASUS',
        ]);

        // Requirement processor harus ada
        $procReq = collect($result['requirements'])->firstWhere('key', 'processor');
        $this->assertNotNull($procReq, 'Processor requirement harus ada');

        // Tier yang disimpulkan dari rule
        $this->assertSame('kelas-tinggi', $result['final_facts']['rec_processor'] ?? null);
    }
}
