<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosticEndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_wizard_to_recommendation_result_is_consistent_end_to_end(): void
    {
        $user = User::factory()->create();
        $laptop = LaptopSpec::factory()->create([
            'brand' => 'ASUS',
            'model' => 'FC Laptop 16',
            'price' => 12000000,
            'processor' => 'Intel Core i5',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'NVIDIA RTX 4060',
            'weight_kg' => 1.8,
            'battery_wh' => 60,
            'is_active' => true,
        ]);
        $supportingRule = $this->createRule('Fixture programming rule', 100, [
            ['usage', 'equals', 'programming'],
            ['usage_intensity', 'equals', 'berat'],
        ], [
            'rec_processor' => 'kelas-menengah',
            'rec_ram_gb' => 16,
            'rec_storage_gb' => 1024,
        ]);
        $irrelevantRule = $this->createRule('Fixture nonmatching rule', 10, [
            ['usage', 'equals', 'gaming'],
        ], ['rec_ram_gb' => 32]);

        $inputFacts = [
            'brand' => 'ASUS',
            'budget_range' => '10000000 - 15000000',
            'usage' => 'programming',
            'usage_intensity' => 'berat',
            'application' => ['vscode'],
            'graphics_need' => 'rendah',
            'multitasking' => 'sedang',
            'ram_gb' => '8',
            'storage_gb' => '512',
        ];

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => $inputFacts,
            'wizard' => true,
        ]);
        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $session = DiagnosticSession::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($inputFacts, $session->input_facts);
        $this->assertSame([$supportingRule->id], $session->inference_result['matched_rule_ids']);
        $this->assertNotContains($irrelevantRule->id, $session->inference_result['matched_rule_ids']);

        $finalFacts = $session->inference_result['final_facts'];
        $provenance = $session->inference_result['internal_provenance']['facts'];
        foreach (['rec_processor', 'rec_ram_gb', 'rec_storage_gb'] as $factKey) {
            $this->assertSame($finalFacts[$factKey], $provenance[$factKey]['final_value']);
            $this->assertSame([$supportingRule->id], $provenance[$factKey]['supporting_rule_ids']);
        }

        $recommendation = $session->recommendations()->with('laptopSpec')->firstOrFail();
        $requirements = $recommendation->match_details['requirements'];
        $requiredByKey = collect($requirements)->keyBy('key');
        $this->assertSame('16 GB', $requiredByKey['ram_gb']['required']);
        $this->assertSame('1024 GB', $requiredByKey['storage_gb']['required']);
        $this->assertSame('alternatif', $recommendation->match_details['status']);
        $this->assertSame('kelas-menengah', $requiredByKey['processor']['conclusion_value']);
        $this->assertSame('forward_chaining', $requiredByKey['processor']['provenance_source']);
        $this->assertSame('16 GB', $requiredByKey['ram_gb']['required']);
        foreach ($requirements as $requirement) {
            if (($requirement['evaluated'] ?? false) === true) {
                $this->assertSame(
                    $requirement['passed'],
                    $this->catalogRequirementPasses($recommendation->laptopSpec, $requirement),
                    $requirement['key'].' catalog evaluation disagrees with actual catalog values',
                );
            }
        }

        $this->assertSame('alternatif', $recommendation->match_details['status']);
        $page = $this->get(route('diagnostic-sessions.show', $session));
        $page->assertOk()->assertInertia(fn ($assert) => $assert
            ->component('DiagnosticSession/Show')
            ->where('session.input_facts.usage', 'programming')
            ->where('recommendations.0.match_details.status', 'alternatif')
            ->where('forwardChainingExplanations.0.key', 'processor')
        );

        $explanationResponse = $this->getJson("/api/diagnostic-sessions/{$session->id}")->assertOk();
        $ramExplanation = collect($explanationResponse->json('data.forward_chaining_explanations'))
            ->firstWhere('key', 'ram_gb');
        $this->assertSame(16, $ramExplanation['value']);
        $this->assertSame('Fixture programming rule', $ramExplanation['explanations'][0]['rule']);
        $this->assertStringContainsString('Kebutuhan penggunaan sama dengan programming', $ramExplanation['explanations'][0]['reason']);
        $explanationResponse->assertJsonMissingPath('data.inference_result.internal_provenance');
    }

    public function test_legacy_session_without_provenance_remains_renderable_without_synthetic_explanation(): void
    {
        $user = User::factory()->create();
        $laptop = LaptopSpec::factory()->create();
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah'],
            'status' => 'completed',
            'inference_result' => ['final_facts' => ['rec_ram_gb' => 16], 'matched_rule_ids' => []],
        ]);
        Recommendation::create([
            'diagnostic_session_id' => $session->id,
            'laptop_spec_id' => $laptop->id,
            'rank' => 1,
            'match_reason' => 'Legacy catalog match reason',
            'match_details' => null,
        ]);

        $this->actingAs($user)->get(route('diagnostic-sessions.show', $session))
            ->assertOk()
            ->assertInertia(fn ($assert) => $assert
                ->component('DiagnosticSession/Show')
                ->has('forwardChainingExplanations', 0)
                ->where('recommendations.0.match_reason', 'Legacy catalog match reason')
            );
    }

    /** @param array<int, array{0: string, 1: string, 2: mixed}> $conditions
     * @param  array<string, mixed>  $conclusions
     */
    private function createRule(string $name, int $priority, array $conditions, array $conclusions): Rule
    {
        $rule = Rule::create([
            'name' => $name,
            'priority' => $priority,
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

        foreach ($conclusions as $code => $value) {
            RuleConclusion::create([
                'rule_id' => $rule->id,
                'conclusion_code' => $code,
                'conclusion_value' => $value,
            ]);
        }

        return $rule;
    }

    /** @param array<string, mixed> $requirement */
    private function catalogRequirementPasses(LaptopSpec $laptop, array $requirement): bool
    {
        return match ($requirement['key']) {
            'ram_gb', 'storage_gb', 'battery_wh' => (float) $laptop->{$requirement['key']} >= (float) $requirement['required'],
            'weight_kg' => (float) $laptop->weight_kg <= (float) $requirement['required'],
            'processor' => true,
            'gpu' => true,
            default => false,
        };
    }
}
