<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Models\User;
use App\Services\ForwardChainingService;
use Database\Seeders\ComprehensiveRuleSeeder;
use Database\Seeders\LaptopDataSeeder;
use Database\Seeders\RuleDataSeeder;
use Database\Seeders\SpecificationRuleSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ForwardChainingPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_inference_query_count_is_independent_of_active_rule_count_and_relationships_are_eager_loaded(): void
    {
        $this->seed(LaptopDataSeeder::class);
        $this->seed(RuleDataSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);
        $this->seed(ComprehensiveRuleSeeder::class);
        $session = DiagnosticSession::create([
            'user_id' => User::factory()->create()->id,
            'input_facts' => [
                'usage' => 'programming',
                'application' => ['android-studio', 'docker'],
                'ram_gb' => 16,
                'usage_intensity' => 'berat',
                'budget_range' => '10000000 - 30000000',
            ],
            'status' => 'pending',
        ]);
        $service = app(ForwardChainingService::class);
        $expectedRuleIds = Rule::query()
            ->whereIn('name', [
                'Programming Berat',
                'Programming Berat - Pro Dev',
                'Android Studio Heavy',
                'Docker Containers Heavy',
                'Android Studio + Docker Combo',
                'Programming Laptop',
            ])
            ->pluck('id')
            ->all();
        $queryCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$queryCount): void {
            $queryCount++;
        });

        $result = $service->infer($session);

        $this->assertSame(4, $queryCount);
        $this->assertEqualsCanonicalizing($expectedRuleIds, $result['matched_rule_ids']);
        $this->assertSame('kelas-tinggi', $result['final_facts']['rec_processor']);
        $this->assertSame('16', (string) $result['final_facts']['rec_ram_gb']);
        $this->assertSame(1024, (int) $result['final_facts']['rec_storage_gb']);
        $this->assertSame('complete', $result['inference_status']);
    }

    public function test_forward_chaining_query_and_timing_baseline_is_measured_without_changing_results(): void
    {
        $this->seed(LaptopDataSeeder::class);
        $this->seed(RuleDataSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);
        $this->seed(ComprehensiveRuleSeeder::class);
        $session = DiagnosticSession::create([
            'user_id' => User::factory()->create()->id,
            'input_facts' => [
                'usage' => 'programming',
                'application' => ['android-studio', 'docker'],
                'ram_gb' => 16,
                'usage_intensity' => 'berat',
                'budget_range' => '10000000 - 30000000',
            ],
            'status' => 'pending',
        ]);
        $service = app(ForwardChainingService::class);
        $measurements = [];
        $phase = null;
        $activeRules = [];
        $baselineRules = [];
        DB::listen(function (QueryExecuted $query) use (&$measurements, &$phase): void {
            if ($phase !== null) {
                $measurements[$phase]['query_count']++;
                $measurements[$phase]['db_query_ms'] += $query->time;
                if (in_array($phase, ['forward_chaining', 'unprofiled_forward_chaining'], true)) {
                    $measurements[$phase]['query_durations_ms'][] = $query->time;
                }
            }
        });

        $loadingBenchmarks = ['baseline_rule_loading' => [], 'selective_rule_loading' => []];
        for ($repeat = 0; $repeat < 10; $repeat++) {
            $baselineDuration = $this->measure(static function () use (&$baselineRules): void {
                $baselineRules = Rule::with(['conditions', 'conclusions'])
                    ->where('is_active', true)
                    ->orderByDesc('priority')
                    ->get();
            }, $phase, 'baseline_rule_loading', $measurements);
            $selectiveDuration = $this->measure(static function () use (&$activeRules): void {
                $activeRules = Rule::query()
                    ->select(['id', 'name', 'priority', 'activation'])
                    ->with([
                        'conditions:id,rule_id,fact_key,operator,expected_value',
                        'conclusions:id,rule_id,conclusion_code,conclusion_value',
                    ])
                    ->where('is_active', true)
                    ->orderByDesc('priority')
                    ->get();
            }, $phase, 'selective_rule_loading', $measurements);
            $loadingBenchmarks['baseline_rule_loading'][] = $baselineDuration['elapsed_ms'];
            $loadingBenchmarks['selective_rule_loading'][] = $selectiveDuration['elapsed_ms'];
        }
        $ruleCounts = [
            'active_rule_count' => Rule::where('is_active', true)->count(),
            'condition_count' => RuleCondition::count(),
            'conclusion_count' => RuleConclusion::count(),
            'active_laptop_count' => LaptopSpec::where('is_active', true)->count(),
        ];

        $unprofiledInferenceRuns = [];
        for ($repeat = 0; $repeat < 5; $repeat++) {
            $measurements['unprofiled_inference_runs'][$repeat] = $this->measure(
                function () use (&$unprofiledInferenceRuns, $service, $session): void {
                    $unprofiledInferenceRuns[] = $service->infer($session);
                },
                $phase,
                'unprofiled_forward_chaining',
                $measurements,
            );
        }
        $inferenceResults = [];
        $inferenceProfiles = [];
        for ($repeat = 0; $repeat < 5; $repeat++) {
            $measurements['forward_chaining_runs'][$repeat] = $this->measure(
                function () use (&$inferenceResults, &$inferenceProfiles, $service, $session): void {
                    $profile = [];
                    $inferenceResults[] = $service->infer($session, $profile);
                    $inferenceProfiles[] = $profile;
                },
                $phase,
                'forward_chaining',
                $measurements,
            );
        }
        $inference = $inferenceResults[4];

        $catalogResults = [];
        for ($repeat = 0; $repeat < 5; $repeat++) {
            $measurements['catalog_matching_runs'][$repeat] = $this->measure(
                function () use (&$catalogResults, $service, $session): void {
                    $catalogResults[] = $service->generateRecommendations($session);
                },
                $phase,
                'catalog_matching',
                $measurements,
            );
        }
        $rows = $catalogResults[4];
        $inputFacts = $session->input_facts;
        $storedResult = $session->fresh()->inference_result;
        $finalFacts = $storedResult['final_facts'];
        $provenanceFacts = $storedResult['internal_provenance']['facts'];
        $builtRequirements = $service->buildRequirements(
            $inputFacts,
            $finalFacts,
            $storedResult['inference_status'],
            $provenanceFacts,
        );
        $budgetExpectedRows = LaptopSpec::where('is_active', true)
            ->get()
            ->filter(fn (LaptopSpec $spec): bool => $spec->price >= 10000000 && $spec->price <= 30000000)
            ->keyBy('id');

        $this->assertNotEmpty($inference['matched_rule_ids']);
        $this->assertNotEmpty($rows);
        $this->assertGreaterThan(0, $baselineRules->count());
        $this->assertGreaterThan(0, $activeRules->count());
        foreach ($measurements['forward_chaining_runs'] as $measurement) {
            $this->assertSame(4, $measurement['query_count'], 'Inference should only query rules, eager-loaded relations, and persist its result.');
        }
        foreach ($measurements['catalog_matching_runs'] as $measurement) {
            $this->assertSame(3, $measurement['query_count'], 'Catalog matching query count should remain unchanged.');
        }
        $this->assertSame(
            $finalFacts,
            $storedResult['final_facts'],
        );
        $this->assertSame(
            $finalFacts,
            $session->fresh()->inference_result['final_facts'],
        );
        $this->assertSame(
            $inference['matched_rule_ids'],
            $storedResult['matched_rule_ids'],
        );
        $this->assertNotEmpty($provenanceFacts);
        $this->assertNotEmpty($builtRequirements['requirements']);
        foreach ($rows as $id => $row) {
            $this->assertArrayHasKey($id, $budgetExpectedRows->all());
            $this->assertContains($row['status'], ['sesuai', 'alternatif']);
        }
        $this->assertSame($builtRequirements['requirements'], $service->buildRequirements(
            $inputFacts,
            $finalFacts,
            $storedResult['inference_status'],
            $provenanceFacts,
        )['requirements']);
        $this->assertSame(
            array_column($rows, 'status'),
            array_column($catalogResults[4], 'status'),
        );
        $storedInference = $session->fresh()->inference_result;
        $this->assertSame($inference['final_facts'], $storedInference['final_facts']);
        $this->assertSame($inference['matched_rule_ids'], $storedInference['matched_rule_ids']);
        $this->assertSame($inference['inference_log'], $storedInference['log']);
        $this->assertArrayHasKey('internal_provenance', $storedInference);
        foreach (array_slice($unprofiledInferenceRuns, 0) as $result) {
            $this->assertSame($inference['final_facts'], $result['final_facts']);
            $this->assertSame($inference['matched_rule_ids'], $result['matched_rule_ids']);
            $this->assertSame($inference['inference_status'], $result['inference_status']);
        }
        foreach (array_slice($inferenceResults, 1) as $result) {
            $this->assertSame($inference['final_facts'], $result['final_facts']);
            $this->assertSame($inference['matched_rule_ids'], $result['matched_rule_ids']);
            $this->assertSame($inference['inference_status'], $result['inference_status']);
        }
        foreach (array_slice($catalogResults, 1) as $result) {
            $this->assertSame(array_keys($rows), array_keys($result));
            $this->assertSame(array_column($rows, 'status'), array_column($result, 'status'));
        }
        $ruleCounts['catalog_candidate_count'] = count($rows);
        $ruleLoading['fixture_counts'] = $ruleCounts;
        $profileAverages = [];
        foreach (array_keys($inferenceProfiles[0]) as $key) {
            $profileAverages[$key] = array_sum(array_column($inferenceProfiles, $key)) / count($inferenceProfiles);
        }
        $inferenceQueryDurations = $measurements['forward_chaining']['query_durations_ms'];
        $fwritePayload = [
            'loading_benchmarks_ms' => $loadingBenchmarks,
            'unprofiled_inference_runs' => $measurements['unprofiled_inference_runs'],
            'inference_profiles' => $inferenceProfiles,
            'profile_averages' => $profileAverages,
            'inference_query_durations_ms' => $inferenceQueryDurations,
            'forward_chaining_runs' => $measurements['forward_chaining_runs'],
            'catalog_matching_runs' => $measurements['catalog_matching_runs'],
        ];
        fwrite(STDERR, 'Forward Chaining repeated measurements: '.json_encode($fwritePayload, JSON_THROW_ON_ERROR).PHP_EOL);
    }

    private function measure(callable $callback, ?string &$phase, string $name, array &$measurements): array
    {
        $measurements[$name] ??= ['query_count' => 0, 'db_query_ms' => 0.0];
        $queryCountBefore = $measurements[$name]['query_count'];
        $queryTimeBefore = $measurements[$name]['db_query_ms'];
        $memoryBeforeUsed = memory_get_usage(false);
        $memoryBeforeAllocated = memory_get_usage(true);
        $phase = $name;
        $start = hrtime(true);
        $callback();
        $elapsed = (hrtime(true) - $start) / 1_000_000;
        $phase = null;

        return [
            'elapsed_ms' => $elapsed,
            'query_count' => $measurements[$name]['query_count'] - $queryCountBefore,
            'db_query_ms' => $measurements[$name]['db_query_ms'] - $queryTimeBefore,
            'peak_used_bytes' => memory_get_peak_usage(false),
            'peak_allocated_bytes' => memory_get_peak_usage(true),
            'used_delta_bytes' => memory_get_usage(false) - $memoryBeforeUsed,
            'allocated_delta_bytes' => memory_get_usage(true) - $memoryBeforeAllocated,
        ];
    }
}
