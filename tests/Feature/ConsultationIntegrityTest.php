<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Models\User;
use App\Services\ConsultationSchemaService;
use App\Services\ForwardChainingService;
use Database\Seeders\ComprehensiveRuleSeeder;
use Database\Seeders\ConsultationQuestionSeeder;
use Database\Seeders\LaptopDataSeeder;
use Database\Seeders\RuleDataSeeder;
use Database\Seeders\SpecificationRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function seedKnowledgeBase(): void
    {
        $this->seed(RuleDataSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);
        $this->seed(ComprehensiveRuleSeeder::class);
    }

    public function test_comprehensive_rules_follow_engine_conclusion_vocabulary(): void
    {
        $this->seedKnowledgeBase();

        $processorValues = Rule::query()
            ->whereHas('conclusions', fn ($q) => $q->where('conclusion_code', 'rec_processor'))
            ->with('conclusions')
            ->get()
            ->flatMap(fn ($rule) => $rule->conclusions
                ->where('conclusion_code', 'rec_processor')
                ->pluck('conclusion_value'))
            ->unique()
            ->values()
            ->all();

        $this->assertNotEmpty($processorValues);
        foreach ($processorValues as $value) {
            $this->assertContains($value, ['kelas-dasar', 'kelas-menengah', 'kelas-tinggi']);
        }

        $gpuValues = Rule::query()
            ->whereHas('conclusions', fn ($q) => $q->where('conclusion_code', 'rec_gpu'))
            ->with('conclusions')
            ->get()
            ->flatMap(fn ($rule) => $rule->conclusions
                ->where('conclusion_code', 'rec_gpu')
                ->pluck('conclusion_value'))
            ->unique()
            ->values()
            ->all();

        $this->assertNotEmpty($gpuValues);
        foreach ($gpuValues as $value) {
            $this->assertContains($value, ['dedicated', 'integrated']);
        }

        // Kode kesimpulan lama yang tidak dikonsumsi engine tidak boleh dipakai.
        $this->assertSame(0, RuleConclusion::where('conclusion_code', 'rec_graphics')->count());
        $this->assertSame(0, RuleConclusion::where('conclusion_code', 'prefer_brand')->count());
    }

    public function test_all_rules_have_conditions_and_conclusions_without_duplicates(): void
    {
        $this->seedKnowledgeBase();

        $this->assertSame(0, Rule::doesntHave('conditions')->count());
        $this->assertSame(0, Rule::doesntHave('conclusions')->count());

        $duplicates = Rule::select('name')
            ->groupBy('name')
            ->havingRaw('count(*) > 1')
            ->get();

        $this->assertCount(0, $duplicates);
    }

    public function test_wizard_submission_enforces_required_schema_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'wizard' => true,
            'input_facts' => [
                'usage' => 'kuliah',
            ],
        ]);

        $response->assertSessionHasErrors(['input_facts']);
        $this->assertDatabaseCount('diagnostic_sessions', 0);
    }

    public function test_legacy_submission_without_wizard_flag_accepts_partial_facts(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'budget_range' => '< 10000000',
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('diagnostic_sessions', 1);
    }

    public function test_unknown_fact_key_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'field_tidak_dikenal' => 'x',
            ],
        ]);

        $response->assertSessionHasErrors(['input_facts']);
        $this->assertDatabaseCount('diagnostic_sessions', 0);
    }

    public function test_consultation_schema_has_friendly_labels_and_hints(): void
    {
        $this->seed(ConsultationQuestionSeeder::class);

        $schema = app(ConsultationSchemaService::class)->formSchema();
        $byKey = collect($schema)->keyBy('field_key');

        $this->assertTrue($byKey->has('budget_range'));
        $budgetLabels = collect($byKey['budget_range']['options'])->pluck('label')->implode(' ');
        $this->assertStringContainsString('Rp', $budgetLabels);

        $usageOption = collect($byKey['usage']['options'])->firstWhere('value', 'kuliah');
        $this->assertSame('Kuliah & Tugas', $usageOption['label']);
        $this->assertNotEmpty($usageOption['hint']);

        $brandOption = collect($byKey['brand']['options'])->firstWhere('value', 'any');
        $this->assertSame('Tidak ada preferensi', $brandOption['label']);
    }

    public function test_kb_validation_reports_no_errors_for_seeded_rules(): void
    {
        $this->seedKnowledgeBase();

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.kb-validation.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/KbValidation/Index')
                ->where('summary.errors', 0)
                ->where('summary.warnings', 0));
    }

    public function test_kb_validation_includes_rule_details_for_the_modal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rule = Rule::create([
            'name' => 'Aturan detail modal',
            'description' => 'Keterangan aturan untuk pengguna.',
            'priority' => 7,
            'is_active' => true,
            'activation' => 'once',
        ]);
        RuleCondition::create([
            'rule_id' => $rule->id,
            'fact_key' => 'unknown_fact_for_modal',
            'operator' => 'equals',
            'expected_value' => 'kuliah',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule->id,
            'conclusion_code' => 'rec_ram_gb',
            'conclusion_value' => '8',
            'confidence' => 0.9,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kb-validation.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/KbValidation/Index')
                ->where('issues.0.rule_id', $rule->id)
                ->where('issues.0.description', 'Keterangan aturan untuk pengguna.')
                ->where('issues.0.conditions.0.fact_key', 'unknown_fact_for_modal')
                ->where('issues.0.conditions.0.expected_value', 'kuliah')
                ->where('issues.0.conclusions.0.conclusion_code', 'rec_ram_gb')
                ->where('issues.0.conclusions.0.conclusion_value', '8'));
    }

    public function test_wizard_rejects_empty_required_multi_select(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'wizard' => true,
            'input_facts' => [
                'usage' => 'kuliah',
                'application' => [],
                'usage_intensity' => 'ringan',
                'graphics_need' => 'rendah',
                'multitasking' => 'rendah',
                'budget_range' => '< 10000000',
            ],
        ]);

        $response->assertSessionHasErrors(['input_facts']);
        $this->assertDatabaseCount('diagnostic_sessions', 0);
    }

    public function test_comprehensive_seeder_repairs_legacy_duplicates_and_stale_values_without_deleting_custom_rules(): void
    {
        $this->seed(ComprehensiveRuleSeeder::class);
        $rule = Rule::where('name', 'Gaming + Low Portability')->firstOrFail();
        $customRule = Rule::create([
            'name' => 'Custom non-seeder rule',
            'priority' => 1,
            'is_active' => true,
            'activation' => 'once',
        ]);
        RuleCondition::create([
            'rule_id' => $customRule->id,
            'fact_key' => 'custom_fact',
            'operator' => 'equals',
            'expected_value' => 'keep',
        ]);

        RuleConclusion::create([
            'rule_id' => $rule->id,
            'conclusion_code' => 'rec_weight_kg',
            'conclusion_value' => 1,
        ]);
        RuleConclusion::create([
            'rule_id' => $rule->id,
            'conclusion_code' => 'rec_weight_kg',
            'conclusion_value' => 1,
        ]);
        RuleCondition::create([
            'rule_id' => $rule->id,
            'fact_key' => 'portability',
            'operator' => 'equals',
            'expected_value' => 'high',
        ]);

        $this->seed(ComprehensiveRuleSeeder::class);
        $this->seed(ComprehensiveRuleSeeder::class);

        $conclusions = $rule->conclusions()->where('conclusion_code', 'rec_weight_kg')->get();
        $this->assertCount(1, $conclusions);
        $this->assertEquals(3, $conclusions->first()->conclusion_value);
        $this->assertSame(1, $rule->conditions()->where('fact_key', 'portability')->count());
        $this->assertSame(1, $customRule->conditions()->count());
        $this->assertDatabaseHas('rules', ['id' => $customRule->id]);
        $this->assertSame(0, RuleConclusion::query()
            ->selectRaw('rule_id, conclusion_code, conclusion_value, count(*) as duplicate_count')
            ->groupBy('rule_id', 'conclusion_code', 'conclusion_value')
            ->havingRaw('count(*) > 1')
            ->count());
    }

    public function test_incomplete_inference_never_marks_a_catalog_candidate_as_suitable(): void
    {
        $this->seed(LaptopDataSeeder::class);
        $session = DiagnosticSession::create([
            'user_id' => User::factory()->create()->id,
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '< 10000000'],
            'inference_result' => [
                'final_facts' => ['rec_ram_gb' => 4],
                'inference_status' => 'incomplete_specifications',
                'missing_specification_keys' => ['rec_processor'],
            ],
            'status' => 'pending',
        ]);

        $service = app(ForwardChainingService::class);
        $session->inference_result = [
            'final_facts' => ['rec_ram_gb' => 4],
            'inference_status' => 'incomplete_specifications',
            'missing_specification_keys' => ['rec_processor'],
        ];
        $session->save();
        $recommendations = $service->generateRecommendations($session);

        $this->assertNotEmpty($recommendations);
        foreach ($recommendations as $recommendation) {
            $this->assertNotSame('sesuai', $recommendation['status']);
        }
    }

    public function test_weight_and_battery_conclusions_become_requirements(): void
    {
        $built = app(ForwardChainingService::class)
            ->buildRequirements([], [
                'rec_weight_kg' => 1.7,
                'rec_battery_wh' => 45,
            ]);

        $requirements = collect($built['requirements']);

        $weight = $requirements->firstWhere('key', 'weight_kg');
        $battery = $requirements->firstWhere('key', 'battery_wh');

        $this->assertNotNull($weight);
        $this->assertSame('less_than_or_equal', $weight['operator']);
        $this->assertSame(1.7, (float) $weight['required']);

        $this->assertNotNull($battery);
        $this->assertSame('greater_than_or_equal', $battery['operator']);
        $this->assertSame(45.0, (float) $battery['required']);
    }
}
