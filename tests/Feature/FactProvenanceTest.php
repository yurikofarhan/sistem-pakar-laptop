<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Models\User;
use App\Services\ForwardChainingExplanationService;
use App\Services\ForwardChainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactProvenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_provenance_records_same_weaker_and_conflicting_conclusions_and_reusable_firings(): void
    {
        $user = User::factory()->create();
        $first = $this->createRule('First RAM', 'once', 120, [['usage', 'equals', 'programming']], [
            'rec_ram_gb' => 8,
            'stage' => 'ready',
        ]);
        $same = $this->createRule('Same RAM', 'once', 110, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 8]);
        $stronger = $this->createRule('Stronger RAM', 'once', 100, [['stage', 'equals', 'ready']], ['rec_ram_gb' => 16]);
        $weaker = $this->createRule('Weaker RAM', 'once', 90, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 8]);
        $dedicated = $this->createRule('Dedicated GPU', 'once', 80, [['usage', 'equals', 'programming']], ['rec_gpu' => 'dedicated']);
        $conflict = $this->createRule('Conflicting metadata', 'once', 70, [['usage', 'equals', 'programming']], ['stage' => 'other']);
        $observer = $this->createRule('Reusable observer', 'reusable', 60, [['rec_ram_gb', 'greater_than_or_equal', 8]], ['iteration_marker' => 'second', 'rec_weight_kg' => 2]);

        $result = app(ForwardChainingService::class)->infer(DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'programming'],
            'status' => 'in_progress',
        ]));

        $session = DiagnosticSession::query()->latest('id')->firstOrFail();
        $facts = $session->inference_result['internal_provenance']['facts'];
        $ramContributors = $facts['rec_ram_gb']['supporting_rule_ids'];
        $this->assertSame(16, $result['final_facts']['rec_ram_gb']);
        $this->assertSame([$stronger->id], $ramContributors);
        $publicExplanation = app(ForwardChainingExplanationService::class)->forInferenceResult(
            $session->inference_result,
        );
        $publicRamExplanation = collect($publicExplanation)->firstWhere('key', 'ram_gb');
        $this->assertNotNull($publicRamExplanation);
        $this->assertSame(['Stronger RAM'], collect($publicRamExplanation['explanations'])->pluck('rule')->all());
        $this->assertContains($first->id, array_column($facts['rec_ram_gb']['contributions'], 'rule_id'));
        $this->assertContains($same->id, array_column($facts['rec_ram_gb']['contributions'], 'rule_id'));
        $this->assertSame($result['final_facts'], DiagnosticSession::query()->latest('id')->firstOrFail()->inference_result['final_facts']);
        $this->assertContains('same_value', array_column($facts['rec_ram_gb']['contributions'], 'merge_outcome'));
        $sameContribution = collect($facts['rec_ram_gb']['contributions'])
            ->first(fn (array $contribution): bool => $contribution['rule_id'] === $same->id);
        $this->assertSame(8, $sameContribution['resulting_value']);
        $this->assertSame(16, $facts['rec_ram_gb']['final_value']);
        $this->assertSame($result['final_facts'], DiagnosticSession::query()->latest('id')->firstOrFail()->inference_result['final_facts']);
        $this->assertNotContains($first->id, $ramContributors);
        $this->assertNotContains($same->id, $ramContributors);
        $this->assertContains('rejected_weaker', array_column($facts['rec_ram_gb']['contributions'], 'merge_outcome'));
        $this->assertContains('written', array_column($facts['rec_gpu']['contributions'], 'merge_outcome'));
        $this->assertContains('rejected_weaker', array_column($facts['rec_ram_gb']['contributions'], 'merge_outcome'));
        $this->assertContains($dedicated->id, $facts['rec_gpu']['supporting_rule_ids']);
        $this->assertContains('rejected_conflict', array_column($facts['stage']['contributions'], 'merge_outcome'));
        $this->assertContains($conflict->id, array_column($facts['stage']['contributions'], 'rule_id'));
        $this->assertNotContains($conflict->id, $facts['stage']['supporting_rule_ids']);
        $observerFirings = collect($facts['rec_weight_kg']['contributions'])
            ->where('rule_id', $observer->id)
            ->values();
        $this->assertGreaterThanOrEqual(1, $observerFirings->count());
        $this->assertSame(
            $observerFirings->count(),
            count(array_unique(array_column($observerFirings->all(), 'firing_index'))),
        );
        $this->assertNotNull($observerFirings->first()['iteration']);
        $this->assertNotNull($observerFirings->first()['firing_index']);
        $this->assertSame([$observer->id], $facts['rec_weight_kg']['supporting_rule_ids']);
        $this->assertSame(16, $result['final_facts']['rec_ram_gb']);
        $this->assertContains($weaker->id, $result['matched_rule_ids']);
    }

    public function test_public_explanation_lists_only_rules_supporting_final_requirement(): void
    {
        $user = User::factory()->create();
        $first = $this->createRule('Initial RAM', 'once', 120, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 8]);
        $same = $this->createRule('Same RAM supporter', 'once', 110, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 8]);
        $stronger = $this->createRule('Final RAM supporter', 'once', 100, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 16]);
        $irrelevant = $this->createRule('Unrelated fired rule', 'once', 90, [['usage', 'equals', 'programming']], ['brand_preference' => 'Asus']);
        $rejected = $this->createRule('Rejected RAM proposal', 'once', 80, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 8]);
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'programming'],
            'status' => 'in_progress',
        ]);
        app(ForwardChainingService::class)->infer($session);
        $session->refresh();

        $explanations = app(ForwardChainingExplanationService::class)->forInferenceResult($session->inference_result);
        $ram = collect($explanations)->firstWhere('key', 'ram_gb');
        $supporterIds = collect($ram['explanations'])->pluck('rule')->all();

        $this->assertSame(16, $ram['value']);
        $this->assertContains('Final RAM supporter', $supporterIds);
        $this->assertNotContains('Initial RAM', $supporterIds);
        $this->assertNotContains('Same RAM supporter', $supporterIds);
        $this->assertNotContains('Rejected RAM proposal', $supporterIds);
        $this->assertNotContains('Unrelated fired rule', $supporterIds);
        $this->assertContains($first->id, $session->inference_result['matched_rule_ids']);
        $this->assertContains($same->id, $session->inference_result['matched_rule_ids']);
        $this->assertContains($stronger->id, $session->inference_result['matched_rule_ids']);
        $this->assertContains($irrelevant->id, $session->inference_result['matched_rule_ids']);
        $this->assertContains($rejected->id, $session->inference_result['matched_rule_ids']);
    }

    public function test_legacy_input_and_missing_provenance_produce_no_forward_chaining_explanation(): void
    {
        $service = app(ForwardChainingExplanationService::class);
        $this->assertSame([], $service->forInferenceResult([
            'final_facts' => ['rec_ram_gb' => 16],
            'matched_rule_ids' => [],
        ]));
        $this->assertSame([], $service->forInferenceResult([
            'final_facts' => ['rec_ram_gb' => 16],
            'matched_rule_ids' => [123456],
            'internal_provenance' => [],
        ]));

    }

    public function test_non_fired_rule_is_not_fact_provenance_support(): void
    {
        $user = User::factory()->create();
        $fired = $this->createRule('Fired RAM', 'once', 100, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 16]);
        $notFired = $this->createRule('Unmatched RAM', 'once', 90, [['application', 'contains_all', ['blender', 'photoshop']]], ['rec_ram_gb' => 32]);
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'programming', 'application' => ['blender']],
            'status' => 'in_progress',
        ]);
        app(ForwardChainingService::class)->infer($session);
        $session->refresh();

        $supporters = $session->inference_result['internal_provenance']['facts']['rec_ram_gb']['supporting_rule_ids'];
        $this->assertContains($fired->id, $supporters);
        $this->assertNotContains($notFired->id, $supporters);
        $this->assertNotContains($notFired->id, $session->inference_result['matched_rule_ids']);
    }

    public function test_inference_requirement_contains_conclusion_and_supporting_rule_ids(): void
    {
        $user = User::factory()->create();
        $rule = $this->createRule('RAM inference', 'once', 100, [['usage', 'equals', 'programming']], ['rec_ram_gb' => 16]);
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'programming', 'budget_range' => '10000000 - 15000000'],
            'status' => 'in_progress',
        ]);
        app(ForwardChainingService::class)->infer($session);
        $session->refresh();
        $rows = app(ForwardChainingService::class)->generateRecommendations($session);
        $requirements = app(ForwardChainingService::class)->buildRequirements(
            $session->input_facts,
            $session->inference_result['final_facts'],
            $session->inference_result['inference_status'],
            $session->inference_result['internal_provenance']['facts'],
        )['requirements'];
        $requirement = collect($requirements)->first(fn (array $row): bool => $row['key'] === 'ram_gb');
        $this->assertNotNull($requirement);
        $this->assertSame('inference', $requirement['source']);
        $this->assertSame('rec_ram_gb', $requirement['conclusion_key']);
        $this->assertSame(16, $requirement['conclusion_value']);
        $this->assertSame([$rule->id], $requirement['supporting_rule_ids']);
        $this->assertSame('forward_chaining', $requirement['provenance_source']);

        $staleProvenanceRequirements = app(ForwardChainingService::class)->buildInferenceRequirements(
            ['rec_ram_gb' => 16],
            ['rec_ram_gb' => [
                'final_value' => 8,
                'supporting_rule_ids' => [$rule->id],
            ]],
        )['requirements'];
        $staleRequirement = collect($staleProvenanceRequirements)->firstWhere('key', 'ram_gb');
        $this->assertSame([], $staleRequirement['supporting_rule_ids']);
    }

    private function createRule(string $name, string $activation, int $priority, array $conditions, array $conclusions): Rule
    {
        $rule = Rule::create([
            'name' => $name,
            'activation' => $activation,
            'is_active' => true,
            'priority' => $priority,
        ]);

        foreach ($conditions as [$key, $operator, $value]) {
            RuleCondition::create([
                'rule_id' => $rule->id,
                'fact_key' => $key,
                'operator' => $operator,
                'expected_value' => $value,
            ]);
        }

        foreach ($conclusions as $key => $value) {
            RuleConclusion::create([
                'rule_id' => $rule->id,
                'conclusion_code' => $key,
                'conclusion_value' => $value,
            ]);
        }

        return $rule;
    }
}
