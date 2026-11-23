<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use Database\Seeders\ComprehensiveRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprehensiveRuleSeederRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_repairs_legacy_duplicates_and_stale_values_idempotently_without_deleting_custom_rules(): void
    {
        $this->seed(ComprehensiveRuleSeeder::class);
        $rule = Rule::where('name', 'Gaming + Low Portability')->firstOrFail();
        $customRule = Rule::create([
            'name' => 'Custom operator rule',
            'priority' => 1,
            'activation' => 'once',
            'is_active' => true,
        ]);
        RuleCondition::create([
            'rule_id' => $customRule->id,
            'fact_key' => 'custom_fact',
            'operator' => 'equals',
            'expected_value' => 'keep',
        ]);
        $staleConclusion = RuleConclusion::create([
            'rule_id' => $rule->id,
            'conclusion_code' => 'rec_weight_kg',
            'conclusion_value' => 1.0,
        ]);
        RuleConclusion::create([
            'rule_id' => $rule->id,
            'conclusion_code' => 'rec_weight_kg',
            'conclusion_value' => 1.0,
        ]);
        RuleCondition::create([
            'rule_id' => $rule->id,
            'fact_key' => 'usage',
            'operator' => 'equals',
            'expected_value' => 'kuliah',
        ]);
        RuleCondition::create([
            'rule_id' => $rule->id,
            'fact_key' => 'usage_intensity',
            'operator' => 'equals',
            'expected_value' => 'berat',
        ]);

        $this->seed(ComprehensiveRuleSeeder::class);
        $this->seed(ComprehensiveRuleSeeder::class);

        $weightConclusions = $rule->conclusions()->where('conclusion_code', 'rec_weight_kg')->get();
        $this->assertCount(1, $weightConclusions);
        $this->assertEquals(3.0, $weightConclusions->first()->conclusion_value);
        $this->assertDatabaseMissing('rule_conclusions', ['id' => $staleConclusion->id]);
        $this->assertSame(1, $rule->conditions()->where('fact_key', 'usage')->where('expected_value', '"gaming"')->count());
        $this->assertSame(1, $rule->conditions()->where('fact_key', 'usage_intensity')->where('expected_value', '"berat"')->count());
        $this->assertSame(1, $customRule->conditions()->count());
        $this->assertDatabaseHas('rules', ['id' => $customRule->id, 'name' => 'Custom operator rule']);
        $this->assertSame(0, RuleConclusion::query()
            ->selectRaw('rule_id, conclusion_code, conclusion_value, count(*) as duplicate_count')
            ->groupBy('rule_id', 'conclusion_code', 'conclusion_value')
            ->havingRaw('count(*) > 1')
            ->count());
    }
}
