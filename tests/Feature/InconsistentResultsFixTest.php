<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\User;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresi inkonsistensi hasil sistem pakar:
 * - requirements kosong tidak boleh menghasilkan status `sesuai`;
 * - requirement yang tidak dapat dievaluasi tidak dianggap terpenuhi;
 * - knowledge base kuliah (gaming sekunder + aplikasi) menghasilkan rec_*;
 * - penggabungan rec_* (mergeConclusion) konsisten saat beberapa rule aktif.
 */
class InconsistentResultsFixTest extends TestCase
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

    private function inferFacts(array $facts): array
    {
        $session = $this->makeSession($facts);

        return $this->service->infer($session)['final_facts'];
    }

    private function spec(array $overrides = []): LaptopSpec
    {
        return new LaptopSpec(array_merge([
            'brand' => 'Test',
            'model' => 'TestBook',
            'price' => 12000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris Xe',
            'is_active' => true,
        ], $overrides));
    }

    private function ramRequirement(float $gb): array
    {
        return [
            'key' => 'ram_gb',
            'label' => 'RAM',
            'operator' => 'greater_than_or_equal',
            'required' => $gb,
            'required_label' => $gb.' GB',
            'source' => 'inference',
            'source_label' => 'hasil inferensi (aturan)',
        ];
    }

    // ------------------------------------------------------------------
    // 1-9: Knowledge base kuliah (7 skenario + varian aplikasi/gaming)
    // ------------------------------------------------------------------

    public function test_1_kuliah_vscode_only_gets_light_spec(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'application' => ['vscode'],
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-dasar', $final['rec_processor']);
        $this->assertSame('8', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
    }

    public function test_2_kuliah_android_studio_gets_heavy_spec(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'application' => ['android-studio'],
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
    }

    public function test_3_kuliah_blender_gets_heavy_spec_and_big_storage(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'application' => ['blender'],
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
        $this->assertSame('1000', (string) $final['rec_storage_gb']);
    }

    public function test_4_kuliah_gaming_graphics_low(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'secondary_needs' => ['gaming'],
            'graphics_need' => 'rendah',
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-dasar', $final['rec_processor']);
        $this->assertSame('8', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
    }

    public function test_5_kuliah_gaming_graphics_medium(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'secondary_needs' => ['gaming'],
            'graphics_need' => 'sedang',
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
    }

    public function test_6_kuliah_gaming_graphics_high_gets_dedicated_gpu(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'secondary_needs' => ['gaming'],
            'graphics_need' => 'tinggi',
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('dedicated', $final['rec_gpu']);
    }

    public function test_7a_kuliah_android_studio_gaming_high_merges_to_dedicated(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'application' => ['android-studio'],
            'secondary_needs' => ['gaming'],
            'graphics_need' => 'tinggi',
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('dedicated', $final['rec_gpu']);
    }

    public function test_7b_kuliah_android_studio_gaming_medium_merges_to_integrated(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'application' => ['android-studio'],
            'secondary_needs' => ['gaming'],
            'graphics_need' => 'sedang',
            'budget_range' => '10000000 - 15000000',
        ]);

        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
    }

    public function test_7c_kuliah_android_studio_gaming_low_heavy_app_wins_ram(): void
    {
        $final = $this->inferFacts([
            'usage' => 'kuliah',
            'application' => ['android-studio'],
            'secondary_needs' => ['gaming'],
            'graphics_need' => 'rendah',
            'budget_range' => '10000000 - 15000000',
        ]);

        // B1 (aplikasi berat) menang lewat mergeConclusion (RAM=max, processor=tier tertinggi).
        $this->assertSame('kelas-menengah', $final['rec_processor']);
        $this->assertSame('16', (string) $final['rec_ram_gb']);
        $this->assertSame('integrated', $final['rec_gpu']);
    }

    // ------------------------------------------------------------------
    // 10-13: Evaluasi kandidat (empty / non-evaluatable / sesuai / unmet)
    // ------------------------------------------------------------------

    public function test_10_empty_requirements_never_produce_sesuai(): void
    {
        $result = $this->service->evaluateCandidate(
            $this->spec(),
            ['requirements' => [], 'limitations' => []],
            ['usage' => 'bisnis']
        );

        $this->assertSame('alternatif', $result['status']);
        $this->assertFalse($result['details']['full_match']);
        $this->assertNotEmpty($result['details']['limitations']);
        $this->assertStringContainsString(
            'Tidak ada persyaratan yang dapat dievaluasi',
            implode(' ', $result['details']['limitations'])
        );
    }

    public function test_11_unevaluatable_requirement_does_not_count_as_met(): void
    {
        $requirement = [
            'key' => 'processor',
            'label' => 'Processor',
            'operator' => 'tier_gte',
            'required' => 'kelas-tidak-dikenal',
            'required_tier' => null, // tidak dapat dipetakan -> tidak dievaluasi
            'source' => 'inference',
            'source_label' => 'hasil inferensi (aturan)',
        ];

        $result = $this->service->evaluateCandidate(
            $this->spec(),
            ['requirements' => [$requirement], 'limitations' => []],
            ['usage' => 'kuliah']
        );

        $this->assertSame('alternatif', $result['status']);
        $this->assertFalse($result['details']['full_match']);
        $this->assertFalse($result['details']['requirements'][0]['evaluated']);
        $this->assertStringContainsString(
            'Tidak ada persyaratan yang dapat dievaluasi',
            implode(' ', $result['details']['limitations'])
        );
    }

    public function test_12_candidate_meeting_all_requirements_is_sesuai(): void
    {
        $result = $this->service->evaluateCandidate(
            $this->spec(['ram_gb' => 16]),
            ['requirements' => [$this->ramRequirement(8.0)], 'limitations' => []],
            ['usage' => 'kuliah']
        );

        $this->assertSame('sesuai', $result['status']);
        $this->assertTrue($result['details']['full_match']);
        $this->assertCount(1, $result['details']['met']);
        $this->assertCount(0, $result['details']['unmet']);
    }

    public function test_13_candidate_with_unmet_requirement_is_alternatif(): void
    {
        $result = $this->service->evaluateCandidate(
            $this->spec(['ram_gb' => 4]),
            ['requirements' => [$this->requirementRam16()], 'limitations' => []],
            ['usage' => 'kuliah']
        );

        $this->assertSame('alternatif', $result['status']);
        $this->assertFalse($result['details']['full_match']);
        $this->assertNotEmpty($result['details']['unmet']);
    }

    private function requirementRam16(): array
    {
        return $this->ramRequirement(16.0);
    }

    // ------------------------------------------------------------------
    // End-to-end: usage tanpa knowledge base -> tidak ada kandidat `sesuai`
    // ------------------------------------------------------------------

    public function test_end_to_end_usage_without_requirements_yields_no_full_match(): void
    {
        // 'business' tidak punya aturan rec_* maupun syarat atribut laptop,
        // sehingga requirements kosong -> semua kandidat harus alternatif.
        $session = $this->makeSession([
            'usage' => 'business',
            'budget_range' => '10000000 - 15000000',
        ]);
        $this->service->infer($session);

        $recommendations = $this->service->generateRecommendations($session);

        $this->assertNotEmpty($recommendations);
        foreach ($recommendations as $rec) {
            $this->assertSame('alternatif', $rec['status']);
            $this->assertFalse($rec['details']['full_match']);
            $this->assertStringContainsString(
                'Tidak ada persyaratan yang dapat dievaluasi',
                implode(' ', $rec['details']['limitations'])
            );
        }
    }

    // ------------------------------------------------------------------
    // Guard: tidak ada operator tidak didukung tersisa di rule aktif
    // ------------------------------------------------------------------

    public function test_active_rules_only_use_supported_operators(): void
    {
        $supported = [
            'equals', 'not_equals', 'greater_than', 'greater_than_or_equal',
            'less_than', 'less_than_or_equal', 'in', 'not_in', 'contains',
            'null', 'not_null',
        ];

        $invalid = RuleCondition::query()
            ->whereIn('rule_id', Rule::where('is_active', true)->pluck('id'))
            ->whereNotIn('operator', $supported)
            ->get();

        $this->assertCount(
            0,
            $invalid,
            'Operator tidak didukung ditemukan: '.$invalid->map(
                fn ($c) => "#{$c->rule_id} {$c->fact_key} {$c->operator}"
            )->implode(' | ')
        );
    }
}
