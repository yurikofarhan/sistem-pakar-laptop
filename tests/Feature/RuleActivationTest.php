<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleConclusion;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_rules_are_skipped_in_inference(): void
    {
        $user = \App\Models\User::factory()->create();
        $activeRule = Rule::create([
            'name' => 'Active',
            'priority' => 100,
            'is_active' => true,
            'activation' => 'once',
        ]);
        RuleCondition::create([
            'rule_id' => $activeRule->id,
            'fact_key' => 'usage',
            'operator' => 'equals',
            'expected_value' => 'kuliah',
        ]);
        RuleConclusion::create([
            'rule_id' => $activeRule->id,
            'conclusion_code' => 'category',
            'conclusion_value' => 'student',
        ]);

        $inactiveRule = Rule::create([
            'name' => 'Inactive',
            'priority' => 200,
            'is_active' => false,
            'activation' => 'once',
        ]);
        RuleCondition::create([
            'rule_id' => $inactiveRule->id,
            'fact_key' => 'usage',
            'operator' => 'equals',
            'expected_value' => 'kuliah',
        ]);
        RuleConclusion::create([
            'rule_id' => $inactiveRule->id,
            'conclusion_code' => 'category',
            'conclusion_value' => 'should_not_appear',
        ]);

        $session = \App\Models\DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'in_progress',
        ]);

        $service = new ForwardChainingService();
        $result = $service->infer($session);
        $facts = $result['final_facts'] ?? [];

        $this->assertSame('student', $facts['category'] ?? null);
        $this->assertArrayNotHasKey('should_not_appear', $facts);
    }
}
