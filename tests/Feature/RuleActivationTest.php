<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Models\User;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuleActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_rules_are_skipped_in_inference(): void
    {
        $user = User::factory()->create();
        $activeRule = $this->createRule('Active', 'once', true, [
            ['usage', 'equals', 'kuliah'],
        ], ['category' => 'student']);
        $inactiveRule = $this->createRule('Inactive', 'once', false, [
            ['usage', 'equals', 'kuliah'],
        ], ['other_category' => 'should_not_appear']);

        $result = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, ['usage' => 'kuliah']));

        $this->assertSame('student', $result['final_facts']['category']);
        $this->assertNotContains($inactiveRule->id, $result['matched_rule_ids']);
        $this->assertContains($activeRule->id, $result['matched_rule_ids']);
    }

    public function test_once_rule_fires_at_most_once_when_new_fact_enables_it_again(): void
    {
        $user = User::factory()->create();
        $this->createRule('Create second trigger', 'once', true, [
            ['usage', 'equals', 'kuliah'],
        ], ['stage_two' => 'ready']);
        $rule = $this->createRule('Once rule', 'once', true, [
            ['stage_two', 'equals', 'ready'],
        ], ['once_result' => 'applied']);

        $result = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, ['usage' => 'kuliah']));

        $this->assertSame('applied', $result['final_facts']['once_result']);
        $this->assertSame(1, collect($result['inference_log'])->where('rule_id', $rule->id)->count());
    }

    public function test_reusable_rule_runs_again_when_relevant_fact_set_changes_then_stops(): void
    {
        $user = User::factory()->create();
        $this->createRule('Raise initial RAM requirement', 'once', true, [
            ['usage', 'equals', 'programming'],
        ], ['rec_ram_gb' => 8, 'stage_two' => 'ready'])->update(['priority' => 120]);
        $rule = $this->createRule('Reusable RAM observer', 'reusable', true, [
            ['rec_ram_gb', 'greater_than_or_equal', 8],
        ], ['rec_weight_kg' => 2.0]);
        $rule->update(['priority' => 110]);
        $this->createRule('Raise final RAM requirement', 'once', true, [
            ['stage_two', 'equals', 'ready'],
        ], ['rec_ram_gb' => 16])->update(['priority' => 100]);

        $result = app(ForwardChainingService::class)->infer(
            $this->makeDiagnosticSession($user, ['usage' => 'programming']),
        );

        $this->assertSame(16, $result['final_facts']['rec_ram_gb']);
        $this->assertEquals(2.0, $result['final_facts']['rec_weight_kg']);
        $this->assertSame(2, collect($result['inference_log'])->where('rule_id', $rule->id)->count());
        $this->assertNotSame(
            collect($result['inference_log'])->where('rule_id', $rule->id)->first()['new_facts'],
            collect($result['inference_log'])->where('rule_id', $rule->id)->last()['new_facts'],
        );
    }

    public function test_contains_all_combination_that_fires_is_covered_but_partial_selection_is_uncovered(): void
    {
        $user = User::factory()->create();
        $completeRule = $this->createRule('Complete app combination', 'once', true, [
            ['application', 'contains_all', ['android-studio', 'docker']],
        ], ['rec_storage_gb' => 512]);
        $result = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, [
            'application' => ['android-studio', 'docker'],
        ]));

        $this->assertContains($completeRule->id, $result['matched_rule_ids']);
        $this->assertSame([], $result['uncovered_needs']);
        $this->assertSame('complete', $result['inference_status']);
        $this->assertSame(512, $result['final_facts']['rec_storage_gb']);

        $partialRule = $this->createRule('Partial app combination', 'once', true, [
            ['application', 'contains_all', ['android-studio', 'docker']],
        ], ['partial_combo_result' => 'complete']);
        $secondaryNeedRule = $this->createRule('Matching secondary need', 'once', true, [
            ['secondary_needs', 'in', ['video-editing']],
        ], ['secondary_need_result' => 'covered']);
        $incompleteResult = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, [
            'application' => ['android-studio'],
            'secondary_needs' => ['video-editing'],
        ]));

        $this->assertNotContains($partialRule->id, $incompleteResult['matched_rule_ids']);
        $this->assertContains($secondaryNeedRule->id, $incompleteResult['matched_rule_ids']);
        $this->assertSame(['application' => ['android-studio']], $incompleteResult['uncovered_needs']);
        $this->assertSame('partially_covered', $incompleteResult['inference_status']);
    }

    public function test_contains_all_uncovered_status_is_partial_when_other_need_rule_fired(): void
    {
        $user = User::factory()->create();
        $secondaryNeedRule = $this->createRule('Another need fires', 'once', true, [
            ['secondary_needs', 'in', ['video-editing']],
        ], ['other_need' => 'covered']);
        $comboRule = $this->createRule('Missing app combo', 'once', true, [
            ['application', 'contains_all', ['android-studio', 'docker']],
        ], ['combo_result' => 'complete']);

        $result = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, [
            'application' => ['android-studio'],
            'secondary_needs' => ['video-editing'],
        ]));

        $this->assertNotContains($comboRule->id, $result['matched_rule_ids']);
        $this->assertContains($secondaryNeedRule->id, $result['matched_rule_ids']);
        $this->assertSame(['application' => ['android-studio']], $result['uncovered_needs']);
        $this->assertSame('partially_covered', $result['inference_status']);
    }

    public function test_contains_all_coverage_is_based_on_any_fired_complete_combination_rule(): void
    {
        $user = User::factory()->create();
        $firstRule = $this->createRule('First app pair', 'once', true, [
            ['application', 'contains_all', ['android-studio', 'docker']],
        ], ['first_pair' => 'complete']);
        $secondRule = $this->createRule('Second app pair', 'once', true, [
            ['application', 'contains_all', ['docker', 'blender']],
        ], ['second_pair' => 'complete']);

        $complete = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, [
            'application' => ['android-studio', 'docker', 'blender'],
        ]));
        $this->assertContains($firstRule->id, $complete['matched_rule_ids']);
        $this->assertContains($secondRule->id, $complete['matched_rule_ids']);
        $this->assertSame([], $complete['uncovered_needs']);
        $this->assertSame('complete', $complete['inference_status']);

        $partial = app(ForwardChainingService::class)->infer($this->makeDiagnosticSession($user, [
            'application' => ['android-studio', 'blender'],
        ]));
        $this->assertNotContains($firstRule->id, $partial['matched_rule_ids']);
        $this->assertNotContains($secondRule->id, $partial['matched_rule_ids']);
        $this->assertSame(['application' => ['android-studio', 'blender']], $partial['uncovered_needs']);
    }

    private function createRule(string $name, string $activation, bool $active, array $conditions, array $conclusions): Rule
    {
        $rule = Rule::create([
            'name' => $name,
            'activation' => $activation,
            'is_active' => $active,
            'priority' => 100,
        ]);

        foreach ($conditions as [$factKey, $operator, $expected]) {
            RuleCondition::create([
                'rule_id' => $rule->id,
                'fact_key' => $factKey,
                'operator' => $operator,
                'expected_value' => $expected,
            ]);
        }

        foreach ($conclusions as $code => $value) {
            RuleConclusion::create([
                'rule_id' => $rule->id,
                'conclusion_code' => $code,
                'conclusion_value' => $value,
            ]);
        }

        return $rule;
    }

    private function makeDiagnosticSession(User $user, array $facts): DiagnosticSession
    {
        return DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => $facts,
            'status' => 'in_progress',
        ]);
    }
}
