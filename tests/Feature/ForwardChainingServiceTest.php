<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\User;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForwardChainingServiceTest extends TestCase
{
    use RefreshDatabase;

    private ForwardChainingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\LaptopDataSeeder::class);
        $this->seed(\Database\Seeders\RuleDataSeeder::class);
        $this->seed(\Database\Seeders\SpecificationRuleSeeder::class);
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

    // ------------------------------------------------------------------
    // Mesin inferensi Forward Chaining (IF-THEN) — tetap tidak berubah.
    // ------------------------------------------------------------------

    public function test_evaluate_rule_with_all_conditions_met(): void
    {
        $rule = \App\Models\Rule::where('name', 'Budget Student Laptop')->first();
        $facts = [
            'usage' => 'kuliah',
            'budget_range' => '< 10000000',
        ];

        $result = $this->service->evaluateRule($rule, $facts);

        $this->assertTrue($result);
    }

    public function test_evaluate_rule_with_one_condition_not_met(): void
    {
        $rule = \App\Models\Rule::where('name', 'Budget Student Laptop')->first();
        $facts = [
            'usage' => 'kuliah',
            'budget_range' => '> 15000000',
        ];

        $result = $this->service->evaluateRule($rule, $facts);

        $this->assertFalse($result);
    }

    public function test_evaluate_rule_with_missing_fact_returns_false(): void
    {
        $rule = \App\Models\Rule::where('name', 'Budget Student Laptop')->first();
        $facts = [
            'usage' => 'kuliah',
        ];

        $result = $this->service->evaluateRule($rule, $facts);

        $this->assertFalse($result);
    }

    public function test_infer_with_student_usage(): void
    {
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'budget_range' => '< 10000000',
            'ram_gb' => '8',
        ]);

        $result = $this->service->infer($session);

        $this->assertArrayHasKey('inference_log', $result);
        $this->assertArrayHasKey('final_facts', $result);
        $this->assertArrayHasKey('laptop_category', $result['final_facts']);
        $this->assertEquals('budget_student', $result['final_facts']['laptop_category']);
    }

    public function test_infer_chain_rules(): void
    {
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'budget_range' => '< 10000000',
            'ram_gb' => '8',
            'brand' => 'ASUS',
        ]);

        $result = $this->service->infer($session);

        $this->assertArrayHasKey('laptop_category', $result['final_facts']);
        $this->assertArrayHasKey('brand_preference', $result['final_facts']);
        $this->assertEquals('budget_student', $result['final_facts']['laptop_category']);
        $this->assertEquals('ASUS', $result['final_facts']['brand_preference']);
    }

    public function test_infer_gaming_usage(): void
    {
        $session = $this->makeSession([
            'usage' => 'gaming',
            'budget_range' => '> 15000000',
            'ram_gb' => '16',
        ]);

        $result = $this->service->infer($session);

        $this->assertArrayHasKey('laptop_category', $result['final_facts']);
        $this->assertEquals('gaming', $result['final_facts']['laptop_category']);
    }

    // ------------------------------------------------------------------
    // Seleksi kandidat boolean tanpa skor / bobot / persentase.
    // ------------------------------------------------------------------

    public function test_generate_recommendations_returns_boolean_rows_without_scores(): void
    {
        $session = $this->makeSession([
            'brand' => 'ASUS',
            'processor' => 'Intel Core i5',
            'ram_gb' => '8',
            'storage_gb' => '512',
            'budget_range' => '10000000 - 15000000',
            'usage' => 'kuliah',
            'portability' => 'high',
        ]);

        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $this->assertIsArray($rows);
        $this->assertNotEmpty($rows);
        $this->assertLessThanOrEqual(5, count($rows));

        $swift = LaptopSpec::where('model', 'Swift 3 SF314')->firstOrFail();
        $zenbook = LaptopSpec::where('model', 'ZenBook 14 UX425')->firstOrFail();
        $thinkpad = LaptopSpec::where('model', 'ThinkPad E14')->firstOrFail();

        // Semua memenuhi persyaratan -> satu kelompok `sesuai`,
        // urutan harga ASC (bukan skor).
        $this->assertSame([$swift->id, $zenbook->id, $thinkpad->id], array_keys($rows));

        foreach ($rows as $row) {
            $this->assertArrayNotHasKey('score', $row);
            $this->assertArrayHasKey('status', $row);
            $this->assertArrayHasKey('matches', $row);
            $this->assertArrayHasKey('unmet', $row);
            $this->assertArrayHasKey('details', $row);
            $this->assertSame('sesuai', $row['status']);
            $this->assertEmpty($row['unmet']);
            // Brand/portability/budget bukan persyaratan yang dikarang.
            $reasons = strtolower(implode(' ', $row['matches']));
            $this->assertStringNotContainsString('brand', $reasons);
            $this->assertStringNotContainsString('budget', $reasons);
        }

        // Alasan merujuk aturan yang benar-benar terpicu.
        $this->assertContains('Mid-range Student Laptop', $rows[$swift->id]['details']['fired_rules']);
    }

    public function test_grouping_places_suitable_before_alternatives(): void
    {
        // programming: rule KB menuntut RAM >= 16; input hanya RAM >= 8.
        $session = $this->makeSession([
            'ram_gb' => '8',
            'budget_range' => '10000000 - 15000000',
            'usage' => 'programming',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $thinkpad = LaptopSpec::where('model', 'ThinkPad E14')->firstOrFail();
        $swift = LaptopSpec::where('model', 'Swift 3 SF314')->firstOrFail();
        $zenbook = LaptopSpec::where('model', 'ZenBook 14 UX425')->firstOrFail();

        // Kelompok sesuai dulu, lalu alternatif (harga ASC di dalamnya).
        $this->assertSame([$thinkpad->id, $swift->id, $zenbook->id], array_keys($rows));
        $this->assertSame('sesuai', $rows[$thinkpad->id]['status']);
        $this->assertSame('alternatif', $rows[$swift->id]['status']);
        $this->assertSame('alternatif', $rows[$zenbook->id]['status']);
        // Alternatif gagal karena syarat rule, bukan skor rendah.
        $this->assertNotEmpty($rows[$swift->id]['unmet']);
    }

    public function test_gaming_without_attribute_rules_has_no_fabricated_requirements(): void
    {
        $session = $this->makeSession([
            'usage' => 'gaming',
            'budget_range' => '> 15000000',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        // 5 laptop > 15jt lolos gerbang anggaran (termasuk X1 Carbon).
        $this->assertCount(5, $rows);
        foreach ($rows as $row) {
            // Rule gaming tidak memuat syarat atribut laptop -> requirements
            // kosong. Requirements kosong TIDAK boleh diklaim `sesuai`.
            $this->assertSame('alternatif', $row['status']);
            $this->assertSame([], $row['details']['requirements']);
            $this->assertNotEmpty($row['details']['limitations']);
            $this->assertGreaterThan(15000000, (float) $row['details']['price']);
        }

        $prices = array_map(fn ($row) => (float) $row['details']['price'], array_values($rows));
        $sorted = $prices;
        sort($sorted);
        $this->assertSame($sorted, $prices, 'Urutan harus harga ASC, bukan skor');
    }

    public function test_deterministic_order_same_price_uses_brand_then_model(): void
    {
        $tieA = LaptopSpec::create([
            'brand' => 'Acer', 'model' => 'Tie One', 'price' => 9000000,
            'processor' => 'Intel Core i3', 'ram_gb' => 8, 'storage_gb' => 256,
            'graphics' => 'Intel UHD', 'weight_kg' => 1.5, 'is_active' => true,
        ]);
        $tieB = LaptopSpec::create([
            'brand' => 'Zeta', 'model' => 'Tie Two', 'price' => 9000000,
            'processor' => 'Intel Core i3', 'ram_gb' => 8, 'storage_gb' => 256,
            'graphics' => 'Intel UHD', 'weight_kg' => 1.5, 'is_active' => true,
        ]);

        $session = $this->makeSession([
            'budget_range' => '< 10000000',
            'usage' => 'kuliah',
        ]);
        $this->service->infer($session);
        $first = $this->service->generateRecommendations($session);
        $second = $this->service->generateRecommendations($session);

        $this->assertSame(array_keys($first), array_keys($second));

        $vivobook = LaptopSpec::where('model', 'VivoBook 14 A416')->firstOrFail();
        $aspire = LaptopSpec::where('model', 'Aspire 3 A314')->firstOrFail();
        $ideapad = LaptopSpec::where('model', 'IdeaPad Slim 3')->firstOrFail();

        $this->assertSame(
            [$vivobook->id, $aspire->id, $ideapad->id, $tieA->id, $tieB->id],
            array_keys($first),
            'Harga ASC lalu brand ASC (Acer sebelum Zeta) pada harga sama'
        );
    }

    public function test_save_recommendations_stores_null_scores_and_status(): void
    {
        $session = $this->makeSession([
            'brand' => 'ASUS',
            'processor' => 'Intel Core i5',
            'ram_gb' => '8',
            'storage_gb' => '512',
            'budget_range' => '10000000 - 15000000',
            'usage' => 'kuliah',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);
        $this->service->saveRecommendations($session, $rows);

        $this->assertSame(count($rows), $session->recommendations()->count());

        $rank = 1;
        foreach ($session->recommendations()->orderBy('rank')->get() as $rec) {
            $this->assertSame($rank++, $rec->rank);
            $this->assertNotNull($rec->match_reason);
            // Diagnosis baru: tanpa skor, bukan 0/100.
            $this->assertNull($rec->match_score);
            $this->assertNotNull($rec->match_details);
            $this->assertSame('sesuai', $rec->match_details['status']);
        }
    }

    public function test_no_candidate_within_budget_returns_empty(): void
    {
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'budget_range' => '1 - 1000',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $this->assertSame([], $rows);
    }

    public function test_unreachable_requirements_yield_alternatives_not_nothing(): void
    {
        $session = $this->makeSession([
            'brand' => 'MSI',
            'processor' => 'Intel Core i9',
            'ram_gb' => '32',
            'storage_gb' => '1000',
            'budget_range' => '< 10000000',
            'usage' => 'kuliah',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        $this->assertNotEmpty($rows, 'Kandidat dalam anggaran tetap tampil sebagai alternatif');
        $this->assertLessThanOrEqual(5, count($rows));
        foreach ($rows as $row) {
            $this->assertSame('alternatif', $row['status']);
            $this->assertFalse($row['details']['full_match']);
            $this->assertNotEmpty($row['unmet']);
            $this->assertLessThan(10000000, (float) $row['details']['price']);
        }
    }

    public function test_budget_matching_restricts_laptop_selection(): void
    {
        $session = $this->makeSession([
            'budget_range' => '< 10000000',
            'usage' => 'kuliah',
        ]);
        $this->service->infer($session);
        $rows = $this->service->generateRecommendations($session);

        foreach ($rows as $data) {
            $spec = LaptopSpec::find($data['laptop_spec_id']);
            $this->assertLessThan(10000000, (float) $spec->price);
        }
    }
}
