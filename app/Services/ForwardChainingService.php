<?php

namespace App\Services;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use Illuminate\Support\Facades\DB;

class ForwardChainingService
{
    /**
     * Maximum iterations to prevent infinite loop.
     */
    private const MAX_ITERATIONS = 100;

    /**
     * Maksimal kandidat per kelompok tampilan (sesuai / alternatif).
     * Bukan skor, hanya batas tampilan.
     */
    private const MAX_PER_GROUP = 5;

    /**
     * Fact keys excluded from purpose evaluation because they are
     * handled elsewhere (budget is a hard gate, usage selects the rules).
     */
    private const PURPOSE_EXCLUDED_KEYS = ['usage', 'budget_range'];

    /** Conclusions that create mandatory catalog requirements. */
    private const SPECIFICATION_CONCLUSION_KEYS = [
        'rec_processor',
        'rec_ram_gb',
        'rec_storage_gb',
        'rec_gpu',
        'rec_weight_kg',
        'rec_battery_wh',
    ];

    /**
     * Evaluate a single rule against current facts.
     * All conditions use AND logic.
     *
     * @param  array  $facts  ['key' => 'value']
     * @param  iterable|null  $loadedConditions  Eager-loaded conditions, when available
     */
    public function evaluateRule(Rule $rule, array $facts, ?iterable $loadedConditions = null): bool
    {
        $conditions = $loadedConditions ?? $rule->conditions;

        foreach ($conditions as $condition) {
            if (! isset($facts[$condition->fact_key])) {
                return false;
            }

            $actualValue = $facts[$condition->fact_key];
            $expectedValue = $condition->expected_value;

            if (! $this->matchCondition($actualValue, $condition->operator, $expectedValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Match a single condition.
     *
     * @param  mixed  $actualValue
     * @param  mixed  $expectedValue
     */
    private function matchCondition($actualValue, string $operator, $expectedValue): bool
    {
        return match ($operator) {
            'equals' => $this->budgetValuesEqual($actualValue, $expectedValue) || $actualValue == $expectedValue,
            'not_equals' => $actualValue != $expectedValue,
            'greater_than' => $this->compareBudgetValue($actualValue, $expectedValue, $operator) ?? ($actualValue > $expectedValue),
            'greater_than_or_equal' => $this->compareBudgetValue($actualValue, $expectedValue, $operator) ?? ($actualValue >= $expectedValue),
            'less_than' => $this->compareBudgetValue($actualValue, $expectedValue, $operator) ?? ($actualValue < $expectedValue),
            'less_than_or_equal' => $this->compareBudgetValue($actualValue, $expectedValue, $operator) ?? ($actualValue <= $expectedValue),
            'contains_all' => is_array($actualValue) && is_array($expectedValue)
                && array_diff($expectedValue, $actualValue) === [],
            'in' => (function () use ($actualValue, $expectedValue): bool {
                // Array aktual: kondisi benar jika setidaknya satu elemen ada
                // dalam daftar nilai yang diharapkan (semantik OR).
                if (is_array($actualValue)) {
                    return is_array($expectedValue) && ! empty(array_intersect($actualValue, $expectedValue));
                }

                // Scalar aktual: perilaku lama — string ada dalam daftar.
                return is_array($expectedValue) && in_array($actualValue, $expectedValue, true);
            })(),
            'not_in' => (function () use ($actualValue, $expectedValue): bool {
                // Array aktual: kondisi benar jika TIDAK ADA irisan dengan
                // daftar nilai yang diharapkan (kebalikan dari 'in').
                if (is_array($actualValue)) {
                    return is_array($expectedValue) && empty(array_intersect($actualValue, $expectedValue));
                }

                // Scalar aktual: string bukan anggota daftar.
                return is_array($expectedValue) && ! in_array($actualValue, $expectedValue, true);
            })(),
            'contains' => is_string($actualValue) && is_string($expectedValue) && strpos($actualValue, $expectedValue) !== false,
            'null' => $actualValue === null,
            'not_null' => $actualValue !== null,
            default => false,
        };
    }

    /**
     * Kebijakan penggabungan kesimpulan spesifikasi (rec_*) yang deterministik,
     * tidak bergantung pada urutan eksekusi aturan.
     *
     * - rec_ram_gb / rec_storage_gb adalah BATAS MINIMUM kapasitas → nilai
     *   maksimum yang menang (laptop lebih besar tetap memenuhi syarat minimum).
     * - rec_processor (kelas-dasar/menengah/tinggi) → kelas paling tinggi menang.
     * - rec_gpu (dedicated/integrated) → 'dedicated' menang (persyaratan lebih kuat).
     * - Nilai lainnya: kesimpulan baru TIDAK menimpa nilai existing
     *   (yang pertama tercatat dipertahankan).
     *
     * @param  array  $facts  fakta saat ini (referensi dibaca saja)
     * @param  string  $key  konklusi key (mis. rec_ram_gb)
     * @param  mixed  $value  nilai konklusi baru
     * @return bool true bila kesimpulan baru boleh ditulis, false bila diabaikan
     */
    private function mergeConclusion(array &$facts, string $key, $value): bool
    {
        if (! array_key_exists($key, $facts)) {
            return true;
        }

        $existing = $facts[$key];

        // Batas minimum kapasitas: nilai maksimum menang.
        if (in_array($key, ['rec_ram_gb', 'rec_storage_gb'], true)) {
            $existingNum = $this->parseCapacityGb($existing);
            $newNum = $this->parseCapacityGb($value);
            if ($existingNum === null) {
                return true; // lama tidak dapat diparsing, biarkan yang baru.
            }
            if ($newNum === null) {
                return false; // baru tidak dapat diparsing, pertahankan lama.
            }

            return $newNum > $existingNum;
        }

        // Kelas processor: kelas paling tinggi menang.
        if ($key === 'rec_processor') {
            $tiers = ['kelas-dasar' => 1, 'kelas-menengah' => 2, 'kelas-tinggi' => 3];
            $existingTier = $tiers[(string) $existing] ?? 0;
            $newTier = $tiers[(string) $value] ?? 0;

            return $newTier > $existingTier;
        }

        // GPU: 'dedicated' menang (persyaratan lebih kuat dari 'integrated').
        if ($key === 'rec_gpu') {
            $existingIsDedicated = (string) $existing === 'dedicated';
            $newIsDedicated = (string) $value === 'dedicated';

            if ($existingIsDedicated) {
                return false; // existing dedicated sudah terkuat.
            }

            return $newIsDedicated; // baru dedicated → timpa integrated.
        }

        // Nilai lain (metadata/fakta non-spec, mis. laptop_category):
        // pertahankan nilai yang pertama tercatat. Tidak ada overwrite.
        return false;
    }

    /**
     * Classify merge result for internal provenance without changing merge behavior.
     */
    private function factMergeOutcome(string $key, bool $hadExistingValue, $existingValue, $proposedValue, bool $mergeAccepted): string
    {
        if (! $hadExistingValue) {
            return 'written';
        }

        if ($existingValue == $proposedValue) {
            return 'same_value';
        }

        if ($mergeAccepted) {
            return 'written';
        }

        if (in_array($key, ['rec_ram_gb', 'rec_storage_gb'], true)) {
            $existingCapacity = $this->parseCapacityGb($existingValue);
            $proposedCapacity = $this->parseCapacityGb($proposedValue);

            if ($existingCapacity !== null && $proposedCapacity !== null && $proposedCapacity < $existingCapacity) {
                return 'rejected_weaker';
            }
        }

        if ($key === 'rec_processor') {
            $tiers = ['kelas-dasar' => 1, 'kelas-menengah' => 2, 'kelas-tinggi' => 3];

            if (($tiers[(string) $proposedValue] ?? 0) < ($tiers[(string) $existingValue] ?? 0)) {
                return 'rejected_weaker';
            }
        }

        if ($key === 'rec_gpu'
            && (string) $existingValue === 'dedicated'
            && (string) $proposedValue === 'integrated') {
            return 'rejected_weaker';
        }

        return 'rejected_conflict';
    }

    /**
     * Infer conclusions from rules using forward chaining.
     * Process rules in priority DESC order.
     * Stop if max iterations reached or no new facts inferred.
     *
     * @return array ['inference_log' => [], 'final_facts' => []]
     */
    public function infer(DiagnosticSession $session, ?array &$profile = null): array
    {
        $profileEnabled = $profile !== null;
        if ($profileEnabled) {
            $instrumentationStartedAt = hrtime(true);
            $profile = [
                'rule_loading_ns' => 0,
                'rule_activation_ns' => 0,
                'condition_evaluation_ns' => 0,
                'conclusion_merge_ns' => 0,
                'provenance_recording_ns' => 0,
                'instrumentation_ns' => 0,
                'total_ns' => 0,
            ];
            $profileTotalStartedAt = hrtime(true);
            $profile['instrumentation_ns'] += hrtime(true) - $instrumentationStartedAt;
        }

        $facts = $this->flattenFacts($session->input_facts);
        $inferenceLog = [];
        $factProvenance = [];
        $firingIndex = 0;
        $activatedRules = [];
        $matchedRuleIds = [];
        $iteration = 0;

        // Get active rules ordered by priority DESC
        $ruleLoadingStartedAt = $profileEnabled ? hrtime(true) : 0;
        $rules = Rule::with(['conditions', 'conclusions'])
            ->where('is_active', true)
            ->orderBy('priority', 'desc')
            ->get();
        if ($profileEnabled) {
            $profile['rule_loading_ns'] = hrtime(true) - $ruleLoadingStartedAt;
        }

        foreach ($rules as $rule) {
            if (! $rule->relationLoaded('conditions') || ! $rule->relationLoaded('conclusions')) {
                throw new \LogicException('Forward chaining rules require eager-loaded conditions and conclusions.');
            }
        }

        while ($iteration < self::MAX_ITERATIONS) {
            $iteration++;
            $newFacts = [];
            $ruleApplied = false;

            foreach ($rules as $rule) {
                $activationStartedAt = $profileEnabled ? hrtime(true) : 0;
                if ($rule->activation !== 'reusable' && isset($activatedRules[$rule->id])) {
                    if ($profileEnabled) {
                        $profile['rule_activation_ns'] += hrtime(true) - $activationStartedAt;
                    }

                    continue;
                }

                $conditions = $rule->getRelation('conditions');
                $conclusions = $rule->getRelation('conclusions');

                $activationKey = $rule->activation === 'reusable'
                    ? $rule->id.':'.hash('sha256', serialize(array_intersect_key($facts, array_flip($conditions->pluck('fact_key')->all()))))
                    : (string) $rule->id;
                $isActivated = isset($activatedRules[$activationKey]);
                if ($profileEnabled) {
                    $profile['rule_activation_ns'] += hrtime(true) - $activationStartedAt;
                }
                if ($isActivated) {
                    continue;
                }

                $conditionStartedAt = $profileEnabled ? hrtime(true) : 0;
                $ruleMatches = $this->evaluateRule($rule, $facts, $conditions);
                if ($profileEnabled) {
                    $profile['condition_evaluation_ns'] += hrtime(true) - $conditionStartedAt;
                }

                if ($ruleMatches) {
                    // Once rules fire once per inference; reusable rules fire once per distinct matching fact state.
                    $activatedRules[$activationKey] = true;
                    $matchedRuleIds[$rule->id] = $rule->id;
                    $firingIndex++;

                    // Apply conclusions to facts.
                    // Kebijakan penggabungan eksplisit: kesimpulan spesifikasi
                    // (rec_*) digabung secara semantik (batas minimum → nilai
                    // maksimum), BUKAN oleh urutan iterasi/eksekusi aturan.
                    foreach ($conclusions as $conclusion) {
                        $mergeStartedAt = $profileEnabled ? hrtime(true) : 0;
                        $key = $conclusion->conclusion_code;
                        $value = $conclusion->conclusion_value;
                        $existingValue = $facts[$key] ?? null;
                        $hadExistingValue = array_key_exists($key, $facts);
                        $mergeAccepted = $this->mergeConclusion($facts, $key, $value);
                        $mergeOutcome = $this->factMergeOutcome(
                            $key,
                            $hadExistingValue,
                            $existingValue,
                            $value,
                            $mergeAccepted,
                        );
                        if ($profileEnabled) {
                            $profile['conclusion_merge_ns'] += hrtime(true) - $mergeStartedAt;
                        }
                        $provenanceStartedAt = $profileEnabled ? hrtime(true) : 0;

                        $factProvenance[$key] ??= [
                            'fact_key' => $key,
                            'final_value' => $facts[$key] ?? null,
                            'supporting_rule_ids' => [],
                            'contributions' => [],
                        ];
                        $factProvenance[$key]['contributions'][] = [
                            'rule_id' => $rule->id,
                            'rule_name' => $rule->name,
                            'matched_conditions' => $conditions->map(fn ($condition): array => [
                                'fact_key' => $condition->fact_key,
                                'operator' => $condition->operator,
                                'expected_value' => $condition->expected_value,
                            ])->all(),
                            'firing_index' => $firingIndex,
                            'iteration' => $iteration,
                            'previous_value' => $hadExistingValue ? $existingValue : null,
                            'proposed_value' => $value,
                            'merge_outcome' => $mergeOutcome,
                            'resulting_value' => $mergeAccepted ? $value : ($facts[$key] ?? null),
                        ];

                        if ($mergeAccepted) {
                            $facts[$key] = $value;
                            $newFacts[$key] = $value;
                        }

                        $factProvenance[$key]['final_value'] = $facts[$key] ?? null;
                        $supportsCurrentValue = in_array($mergeOutcome, ['written', 'same_value'], true)
                            && ($facts[$key] ?? null) == $value;
                        $supportingRuleIds = $factProvenance[$key]['supporting_rule_ids'];
                        if ($supportsCurrentValue) {
                            if ($mergeOutcome === 'written') {
                                $supportingRuleIds = [];
                            }
                            if (! in_array($rule->id, $supportingRuleIds, true)) {
                                $supportingRuleIds[] = $rule->id;
                            }
                        }
                        $factProvenance[$key]['supporting_rule_ids'] = $supportingRuleIds;
                        if ($profileEnabled) {
                            $profile['provenance_recording_ns'] += hrtime(true) - $provenanceStartedAt;
                        }
                    }

                    if (count($newFacts) > 0) {
                        $ruleApplied = true;
                    }

                    $inferenceLog[] = [
                        'rule_id' => $rule->id,
                        'rule_name' => $rule->name,
                        'applied_at' => now()->toISOString(),
                        'new_facts' => $newFacts,
                    ];
                }
            }

            // Stop if no new facts inferred
            if (! $ruleApplied) {
                break;
            }
        }

        $matchedRules = $rules->whereIn('id', array_values($matchedRuleIds))->values();
        $requestedNeeds = $this->requestedNeedValues($facts);
        $coveredNeeds = $this->coveredNeedValues($requestedNeeds, $matchedRules);
        $uncoveredNeeds = $this->uncoveredNeeds($requestedNeeds, $coveredNeeds);
        $missingSpecificationKeys = $this->missingSpecificationKeys($facts);
        $inferenceStatus = $this->inferenceStatus(
            $matchedRuleIds !== [],
            $uncoveredNeeds,
            $missingSpecificationKeys,
        );

        $session->inference_result = [
            'log' => $inferenceLog,
            'internal_provenance' => ['facts' => $factProvenance],
            'final_facts' => $facts,
            'iterations' => $iteration,
            'matched_rule_ids' => array_values($matchedRuleIds),
            'inference_status' => $inferenceStatus,
            'uncovered_needs' => $uncoveredNeeds,
            'missing_specification_keys' => $missingSpecificationKeys,
        ];
        $session->save();
        if ($profileEnabled) {
            $profile['total_ns'] = hrtime(true) - $profileTotalStartedAt;
        }

        return [
            'inference_log' => $inferenceLog,
            'final_facts' => $facts,
            'iterations' => $iteration,
            'matched_rule_ids' => array_values($matchedRuleIds),
            'inference_status' => $inferenceStatus,
            'uncovered_needs' => $uncoveredNeeds,
            'missing_specification_keys' => $missingSpecificationKeys,
        ];
    }

    /**
     * Collect selected application and secondary-need tokens for coverage tracking.
     *
     * @return array<string, list<mixed>>
     */
    private function requestedNeedValues(array $facts): array
    {
        $requested = [];

        foreach (['application', 'secondary_needs'] as $key) {
            $value = $facts[$key] ?? null;
            if (is_array($value) && $value !== []) {
                $requested[$key] = array_values(array_unique($value, SORT_REGULAR));
            } elseif (is_string($value) && $value !== '') {
                $requested[$key] = [$value];
            }
        }

        return $requested;
    }

    /**
     * @param  array<string, list<mixed>>  $requestedNeeds
     * @return array<string, list<mixed>>
     */
    private function coveredNeedValues(array $requestedNeeds, iterable $matchedRules): array
    {
        $covered = [];

        foreach ($matchedRules as $rule) {
            foreach ($rule->getRelation('conditions') as $condition) {
                $key = $condition->fact_key;
                if (! isset($requestedNeeds[$key])) {
                    continue;
                }

                $requestedValues = $requestedNeeds[$key];
                $expectedValues = is_array($condition->expected_value)
                    ? $condition->expected_value
                    : [$condition->expected_value];

                if ($condition->operator === 'contains_all'
                    && array_diff($expectedValues, $requestedValues) === []) {
                    $covered[$key] = array_merge($covered[$key] ?? [], $expectedValues);

                    continue;
                }

                foreach ($requestedValues as $value) {
                    if ($condition->operator === 'equals' && (string) $condition->expected_value === (string) $value) {
                        $covered[$key][] = $value;
                    } elseif ($condition->operator === 'in' && in_array($value, $expectedValues, true)) {
                        $covered[$key][] = $value;
                    }
                }
            }
        }

        foreach ($covered as $key => $values) {
            $covered[$key] = array_values(array_unique($values, SORT_REGULAR));
        }

        return $covered;
    }

    /**
     * @param  array<string, list<mixed>>  $requestedNeeds
     * @param  array<string, list<mixed>>  $coveredNeeds
     * @return array<string, list<mixed>>
     */
    private function uncoveredNeeds(array $requestedNeeds, array $coveredNeeds): array
    {
        $uncovered = [];

        foreach ($requestedNeeds as $key => $values) {
            $uncoveredValues = array_values(array_diff($values, $coveredNeeds[$key] ?? []));
            if ($uncoveredValues !== []) {
                $uncovered[$key] = $uncoveredValues;
            }
        }

        return $uncovered;
    }

    /** @return list<string> */
    private function missingSpecificationKeys(array $facts): array
    {
        $missing = [];

        foreach (self::SPECIFICATION_CONCLUSION_KEYS as $key) {
            if (! array_key_exists($key, $facts) || $facts[$key] === null || $facts[$key] === '') {
                continue;
            }

            if (in_array($key, ['rec_ram_gb', 'rec_storage_gb'], true)
                && $this->parseCapacityGb($facts[$key]) === null) {
                $missing[] = $key;
            } elseif ($key === 'rec_processor' && $this->inferredProcessorTier((string) $facts[$key]) === null) {
                $missing[] = $key;
            } elseif ($key === 'rec_gpu' && ! in_array($facts[$key], ['integrated', 'dedicated'], true)) {
                $missing[] = $key;
            } elseif ($key === 'rec_weight_kg' && (! is_numeric($facts[$key]) || (float) $facts[$key] <= 0)) {
                $missing[] = $key;
            } elseif ($key === 'rec_battery_wh' && (! is_numeric($facts[$key]) || (float) $facts[$key] <= 0)) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    private function inferenceStatus(bool $hasMatchedRules, array $uncoveredNeeds, array $missingSpecificationKeys): string
    {
        if (! $hasMatchedRules) {
            return 'no_matching_rules';
        }

        if ($uncoveredNeeds !== []) {
            return 'partially_covered';
        }

        if ($missingSpecificationKeys !== []) {
            return 'incomplete_specifications';
        }

        return 'complete';
    }

    /** @return list<string> */
    private function inferenceLimitations(string $status, array $uncoveredNeeds, array $missingSpecificationKeys): array
    {
        $limitations = [];
        if ($status === 'no_matching_rules') {
            $limitations[] = 'Tidak ada rule aktif yang cocok dengan fakta diagnosis.';
        }
        if ($uncoveredNeeds !== []) {
            $descriptions = [];
            foreach ($uncoveredNeeds as $factKey => $values) {
                $descriptions[] = $factKey.': '.implode(', ', array_map('strval', $values));
            }
            $limitations[] = 'Kebutuhan belum tercakup basis pengetahuan ('.implode('; ', $descriptions).'). Admin perlu meninjau dan menambahkan rule yang relevan.';
        }
        if ($missingSpecificationKeys !== []) {
            $limitations[] = 'Kesimpulan spesifikasi belum lengkap; belum dapat memastikan kandidat sesuai. Belum tersedia: '.implode(', ', $missingSpecificationKeys).'.';
        }

        return $limitations;
    }

    /**
     * Flatten nested input facts to single level.
     * Example: ['spec' => ['cpu' => 'Intel']] -> ['spec.cpu' => 'Intel']
     *
     * Array top-level (multi-select) dipertahankan utuh — tidak dipecah.
     * Ini memastikan 'application' berisi ['vscode', 'blender'] agar
     * matchCondition dapat memeriksa irisan elemen (OR semantics).
     */
    private function flattenFacts(array $inputFacts, string $prefix = ''): array
    {
        $flat = [];

        foreach ($inputFacts as $key => $value) {
            $flatKey = $prefix ? "{$prefix}.{$key}" : $key;

            if (is_array($value)) {
                // Top-level array (multi-select): preserve sebagai array utuh.
                // Jangan dipecah ke dot-notation agar matchCondition dapat
                // memeriksa setiap elemen terhadap daftar nilai yang diharapkan.
                if ($prefix === '') {
                    $flat[$key] = $value;

                    continue;
                }
                // Nested array: flatten ke dot-notation (backward compat).
                $flat = array_merge($flat, $this->flattenFacts($value, $flatKey));
            } else {
                $flat[$flatKey] = $value;
            }
        }

        return $flat;
    }

    /**
     * Seleksi kandidat laptop berbasis Forward Chaining tanpa skor.
     *
     * Alur:
     * 1. Anggaran (budget_range) adalah gerbang wajib — laptop di luar
     *    batas langsung dikeluarkan, bukan komponen nilai.
     * 2. Persyaratan minimum berasal dari input eksplisit pengguna
     *    (processor, ram_gb, storage_gb) plus syarat atribut laptop yang
     *    benar-benar ada di basis pengetahuan untuk usage tersebut
     *    (saat ini hanya ram_gb >= 16 dari rule Programming / Content Creation).
     * 3. Tiap laptop dinilai boolean lolos/gagal per syarat.
     *    Lolos semua -> status `sesuai`; gagal sebagian -> `alternatif`.
     * 4. Urutan tampilan BUKAN skor: kelompok `sesuai` dulu (harga ASC,
     *    brand ASC, model ASC), lalu kelompok `alternatif` dengan urutan
     *    yang sama. Tidak ada bobot, persentase, atau hitungan kriteria.
     *
     * @return array ['spec_id' => ['laptop_spec_id'=>int,'status'=>string,'matches'=>[],'unmet'=>[],'details'=>[]]]
     */
    public function generateRecommendations(DiagnosticSession $session): array
    {
        $inputFacts = $session->input_facts ?? [];
        $specs = LaptopSpec::verified()->where('is_active', true)->get();

        $budgetRange = $inputFacts['budget_range'] ?? null;
        if ($budgetRange === null && isset($inputFacts['budget']) && is_numeric($inputFacts['budget'])) {
            $budgetRange = '<= '.(string) $inputFacts['budget'];
        }
        if (! is_string($budgetRange) || $this->parseBudgetConstraint($budgetRange) === null) {
            return [];
        }
        $budgetConstraint = $this->parseBudgetConstraint($budgetRange);
        if (isset($budgetConstraint['operator'], $budgetConstraint['value'])
            && in_array($budgetConstraint['operator'], ['>', '>='], true)) {
            $specs = $specs->filter(fn (LaptopSpec $spec): bool => $this->matchBudgetRange($spec->price, $budgetRange));
            $budgetRange = '> 0';
        }

        // Inference conclusions are authoritative for specification requirements.
        $inferenceResult = $session->inference_result ?? [];
        $finalFacts = $inferenceResult['final_facts'] ?? [];
        $inferenceStatus = $inferenceResult['inference_status'] ?? 'no_matching_rules';
        $uncoveredNeeds = $inferenceResult['uncovered_needs'] ?? [];
        $missingSpecificationKeys = $inferenceResult['missing_specification_keys']
            ?? $this->missingSpecificationKeys($finalFacts);
        $requirements = $this->buildRequirements(
            $inputFacts,
            $finalFacts,
            $inferenceStatus,
            $inferenceResult['internal_provenance']['facts'] ?? [],
        );
        if (($inputFacts['usage'] ?? null) !== null) {
            $purposeResult = $this->purposeRequirements((string) $inputFacts['usage']);
            $requirements['requirements'] = array_merge(
                $requirements['requirements'],
                array_values(array_filter(
                    $purposeResult['requirements'],
                    fn (array $requirement): bool => ! in_array($requirement['key'], array_column($requirements['requirements'], 'key'), true),
                )),
            );
            $requirements['limitations'] = array_merge($requirements['limitations'], $purposeResult['limitations']);
            if (($inputFacts['usage'] ?? null) === 'content-creation' && ! array_key_exists('rec_ram_gb', $finalFacts)) {
                $requirements['requirements'][] = [
                    'key' => 'processor', 'label' => 'Processor', 'operator' => 'tier_gte',
                    'required' => 'kelas-menengah', 'required_tier' => 2, 'source' => 'rule:Content Creation Laptop',
                    'provenance_source' => 'fallback_content_creation',
                    'supporting_rule_ids' => [],
                    'source_label' => 'aturan Content Creation Laptop',
                ];
            }
            if (($inputFacts['usage'] ?? null) === 'programming' && (string) ($inputFacts['ram_gb'] ?? '') === '8') {
                $requirements['requirements'][] = [
                    'key' => 'ram_gb', 'label' => 'RAM', 'operator' => 'greater_than_or_equal',
                    'required' => 16.0, 'required_label' => '16 GB', 'source' => 'rule:Programming Laptop',
                    'provenance_source' => 'fallback_programming',
                    'supporting_rule_ids' => [],
                    'source_label' => 'aturan Programming Laptop',
                ];
            }

        }
        if ($requirements['requirements'] !== [] && $inferenceStatus !== 'incomplete_specifications') {
            $requirements['limitations'] = array_values(array_filter(
                $requirements['limitations'],
                fn (string $limitation): bool => ! str_contains($limitation, 'Kesimpulan spesifikasi belum lengkap;'),
            ));
        }
        $requirements['limitations'] = array_merge($requirements['limitations'], $this->inferenceLimitations(
            $inferenceStatus,
            $uncoveredNeeds,
            $missingSpecificationKeys,
        ));
        if (($inputFacts['usage'] ?? null) === 'kuliah' && $requirements['requirements'] !== []) {
            $requirements['limitations'][] = 'Kebutuhan kuliah: aturan tidak menentukan syarat spesifikasi khusus; hasil memakai pilihan eksplisit pengguna.';
        }

        // Preferensi merek (soft): tidak menyaring kandidat, tetapi
        // dijadikan tie-breaker setelah harga agar preferensi tetap dihargai
        // tanpa mengubah hard constraint anggaran/spesifikasi.
        $preferredBrand = isset($finalFacts['brand_preference']) && $finalFacts['brand_preference'] !== ''
            ? mb_strtolower((string) $finalFacts['brand_preference'])
            : null;

        // Aturan yang terpicu oleh fakta input dihitung sekali untuk semua
        // kandidat (sumber alasan, bukan skor).
        $matchedRuleIds = $inferenceResult['matched_rule_ids'] ?? [];
        $firedRules = $matchedRuleIds === []
            ? []
            : Rule::whereIn('id', $matchedRuleIds)->orderByDesc('priority')->pluck('name')->all();

        $full = [];
        $alternatives = [];

        foreach ($specs as $spec) {
            // Gerbang wajib: di luar anggaran -> buang.
            if ($budgetRange !== null && ! $this->matchBudgetRange($spec->price, $budgetRange)) {
                continue;
            }

            $evaluation = $this->evaluateCandidate($spec, $requirements, $inputFacts, $firedRules);
            $evaluation['details']['inference_status'] = $inferenceStatus;
            $evaluation['details']['uncovered_needs'] = $uncoveredNeeds;
            $evaluation['details']['missing_specification_keys'] = $missingSpecificationKeys;
            $evaluation['details']['no_candidates_meet_requirements'] = false;
            if (in_array($inferenceStatus, ['no_matching_rules', 'partially_covered'], true)
                && empty($requirements['requirements'])) {
                $evaluation['status'] = 'alternatif';
                $evaluation['details']['status'] = 'alternatif';
                $evaluation['details']['full_match'] = false;
            }
            $evaluation['details']['limitations'] = array_values(array_unique(array_merge(
                $evaluation['details']['limitations'],
                $this->inferenceLimitations($inferenceStatus, $uncoveredNeeds, $missingSpecificationKeys),
            )));

            $row = [
                'laptop_spec_id' => $spec->id,
                'status' => $evaluation['status'],
                'matches' => $evaluation['met'],
                'unmet' => $evaluation['unmet'],
                'details' => $evaluation['details'],
                '_sort_price' => (float) $spec->price,
                '_sort_brand' => mb_strtolower((string) $spec->brand),
                '_sort_model' => mb_strtolower((string) $spec->model),
                '_sort_preferred' => $preferredBrand !== null && mb_strtolower((string) $spec->brand) === $preferredBrand ? 0 : 1,
            ];

            if ($evaluation['status'] === 'sesuai') {
                $full[$spec->id] = $row;
            } else {
                $alternatives[$spec->id] = $row;
            }
        }

        $sorter = function ($a, $b) {
            if ($a['_sort_price'] !== $b['_sort_price']) {
                return $a['_sort_price'] <=> $b['_sort_price'];
            }
            if ($a['_sort_preferred'] !== $b['_sort_preferred']) {
                return $a['_sort_preferred'] <=> $b['_sort_preferred'];
            }
            $brandCmp = strcmp($a['_sort_brand'], $b['_sort_brand']);
            if ($brandCmp !== 0) {
                return $brandCmp;
            }

            return strcmp($a['_sort_model'], $b['_sort_model']);
        };

        uasort($full, $sorter);
        uasort($alternatives, $sorter);

        $full = array_slice($full, 0, self::MAX_PER_GROUP, true);
        $alternatives = array_slice($alternatives, 0, self::MAX_PER_GROUP, true);

        // Sesuai dulu, lalu alternatif. Urutan murni tampilan, bukan skor.
        $ordered = $full + $alternatives;

        $noCandidatesMeetRequirements = $full === [];

        foreach ($ordered as $id => $row) {
            unset($ordered[$id]['_sort_price'], $ordered[$id]['_sort_brand'], $ordered[$id]['_sort_model'], $ordered[$id]['_sort_preferred']);
            $ordered[$id]['details']['no_candidates_meet_requirements'] = $noCandidatesMeetRequirements;
            if ($noCandidatesMeetRequirements) {
                $ordered[$id]['details']['limitations'][] = 'Tidak ada laptop yang memenuhi seluruh persyaratan dan anggaran; kandidat yang ditampilkan hanya alternatif.';
            }
        }

        return $ordered;
    }

    /**
     * Susun daftar persyaratan minimum dari input + basis pengetahuan
     * + kesimpulan inferensi spesifikasi.
     *
     * - Input eksplisit: processor (tier), ram_gb, storage_gb.
     * - Rule: syarat atribut laptop yang benar-benar ada pada rule dengan
     *   usage yang sama (mis. ram_gb >= 16 pada Programming / Content Creation).
     *   Rule tanpa syarat atribut laptop (kuliah, gaming, portable, brand)
     *   TIDAK dijadikan persyaratan — dilaporkan sebagai keterbatasan.
     * - Inferensi (final_facts rec_*): bila diagnosis baru menghasilkan
     *   kesimpulan spesifikasi, persyaratan ini adalah sumber UTAMA dan
     *   mengesampingkan persyaratan input/rule untuk atribut yang sama.
     *
     * @param  array  $inputFacts  fakta input pengguna
     * @param  array  $finalFacts  hasil inferensi (opsional; tanpa rec_* = perilaku lama)
     * @return array{requirements: array, limitations: array}
     */
    public function buildRequirements(array $inputFacts, array $finalFacts = [], ?string $inferenceStatus = null, array $factProvenance = []): array
    {
        $requirements = [];
        $limitations = [];

        $specificationRequirements = $this->buildInferenceRequirements($finalFacts, $factProvenance);
        $inferenceRequirementKeys = array_column($specificationRequirements['requirements'], 'key');

        if (isset($inputFacts['processor'])
            && ! in_array('processor', $inferenceRequirementKeys, true)
            && is_string($inputFacts['processor'])
            && trim($inputFacts['processor']) !== '') {
            $tier = $this->classifyProcessorTier($inputFacts['processor']);
            $requirements[] = [
                'key' => 'processor',
                'label' => 'Processor',
                'operator' => 'tier_gte',
                'required' => trim($inputFacts['processor']),
                'required_tier' => $tier,
                'source' => 'input',
                'provenance_source' => 'legacy_input',
                'supporting_rule_ids' => [],
                'source_label' => 'pilihan Anda',
            ];
        }

        $ramInputRequirement = null;
        if (isset($inputFacts['ram_gb'])
            && ! in_array('ram_gb', $inferenceRequirementKeys, true)
            && $this->parseCapacityGb($inputFacts['ram_gb']) !== null) {
            $req = $this->parseCapacityGb($inputFacts['ram_gb']);
            $ramInputRequirement = [
                'key' => 'ram_gb',
                'label' => 'RAM',
                'operator' => 'greater_than_or_equal',
                'required' => $req,
                'required_label' => $this->formatCapacity($req),
                'source' => 'input',
                'provenance_source' => 'legacy_input',
                'supporting_rule_ids' => [],
                'source_label' => 'pilihan Anda',
            ];
            $requirements[] = $ramInputRequirement;
        }

        if (isset($inputFacts['storage_gb'])
            && ! in_array('storage_gb', $inferenceRequirementKeys, true)
            && $this->parseCapacityGb($inputFacts['storage_gb']) !== null) {
            $req = $this->parseCapacityGb($inputFacts['storage_gb']);
            $requirements[] = [
                'key' => 'storage_gb',
                'label' => 'Penyimpanan',
                'operator' => 'greater_than_or_equal',
                'required' => $req,
                'required_label' => $this->formatCapacity($req),
                'source' => 'input',
                'provenance_source' => 'legacy_input',
                'supporting_rule_ids' => [],
                'source_label' => 'pilihan Anda',
            ];
        }

        // Inference conclusions override input and usage-derived values for the same key.
        if (! empty($specificationRequirements['requirements'])) {
            $overrideKeys = array_column($specificationRequirements['requirements'], 'key');
            $requirements = array_values(array_filter(
                $requirements,
                fn ($req) => ! in_array($req['key'], $overrideKeys, true)
            ));
            $requirements = array_merge($requirements, $specificationRequirements['requirements']);
        }
        foreach ($specificationRequirements['limitations'] as $limitation) {
            $limitations[] = $limitation;
        }

        return [
            'requirements' => array_map(function (array $requirement): array {
                if ($requirement['source'] === 'inference') {
                    $requirement['provenance_source'] = 'forward_chaining';
                    $requirement['supporting_rule_ids'] = $requirement['supporting_rule_ids'] ?? [];
                } else {
                    $requirement['provenance_source'] ??= 'legacy_input';
                    $requirement['supporting_rule_ids'] ??= [];
                }

                return $requirement;
            }, $requirements),
            'limitations' => $limitations,
            'inference_status' => $inferenceStatus,
        ];
    }

    /**
     * Susun persyaratan dari kesimpulan spesifikasi hasil inferensi (rec_*).
     *
     * Hanya atribut yang benar-benar disimpulkan aturan dipakai. Atribut
     * tanpa kesimpulan tidak diberi nilai default. Kelas processor dan
     * kategori GPU dipetakan lewat klasifikasi yang dapat dijelaskan; bila
     * klasifikasi tidak dapat ditentukan, atribut dilaporkan tak dievaluasi.
     *
     * @return array{requirements: array, limitations: array}
     */
    public function buildInferenceRequirements(array $finalFacts, array $factProvenance = []): array
    {
        if (empty($finalFacts)) {
            return ['requirements' => [], 'limitations' => []];
        }

        $supportingRuleIdsFor = static function (string $key) use ($finalFacts, $factProvenance): array {
            $provenance = $factProvenance[$key] ?? null;
            if (! is_array($provenance)
                || ! array_key_exists($key, $finalFacts)
                || ! array_key_exists('final_value', $provenance)
                || $provenance['final_value'] != $finalFacts[$key]) {
                return [];
            }

            return is_array($provenance['supporting_rule_ids'] ?? null)
                ? $provenance['supporting_rule_ids']
                : [];
        };

        $requirements = [];
        $limitations = [];

        // processor: `rec_processor` menyimpulkan kelas (dasar/menengah/tinggi).
        if (($rec = $finalFacts['rec_processor'] ?? null) !== null && $rec !== '') {
            $tier = $this->inferredProcessorTier((string) $rec);
            if ($tier === null) {
                $limitations[] = 'Hasil inferensi processor ('.(string) $rec.') tidak dapat dipetakan ke tingkat keluarga processor untuk pencocokan katalog.';
            } else {
                $requirements[] = [
                    'key' => 'processor',
                    'label' => 'Processor',
                    'operator' => 'tier_gte',
                    'required' => (string) $rec,
                    'required_label' => $this->inferredProcessorLabel((string) $rec),
                    'required_tier' => $tier,
                    'source' => 'inference',
                    'provenance_source' => 'forward_chaining',
                    'conclusion_key' => 'rec_processor',
                    'conclusion_value' => $rec,
                    'supporting_rule_ids' => $supportingRuleIdsFor('rec_processor'),
                    'source_label' => 'hasil inferensi (aturan)',
                ];
            }
        }

        // RAM: `rec_ram_gb` menyimpulkan batas minimum kapasitas.
        if (isset($finalFacts['rec_ram_gb']) && $finalFacts['rec_ram_gb'] !== '') {
            $ramGb = $this->parseCapacityGb($finalFacts['rec_ram_gb']);
            if ($ramGb === null) {
                $limitations[] = 'Hasil inferensi RAM ('.(string) $finalFacts['rec_ram_gb'].') tidak dapat dijadikan batas kapasitas untuk pencocokan katalog.';
            } else {
                $requirements[] = [
                    'key' => 'ram_gb',
                    'label' => 'RAM',
                    'operator' => 'greater_than_or_equal',
                    'required' => $ramGb,
                    'required_label' => $this->formatCapacity($ramGb),
                    'source' => 'inference',
                    'provenance_source' => 'forward_chaining',
                    'conclusion_key' => 'rec_ram_gb',
                    'conclusion_value' => $finalFacts['rec_ram_gb'],
                    'supporting_rule_ids' => $supportingRuleIdsFor('rec_ram_gb'),
                    'source_label' => 'hasil inferensi (aturan)',
                ];
            }
        }

        // Storage: `rec_storage_gb` menyimpulkan batas minimum kapasitas.
        // Tidak menambahkan "SSD" — basis pengetahuan hanya menentukan kapasitas.
        if (isset($finalFacts['rec_storage_gb']) && $finalFacts['rec_storage_gb'] !== '') {
            $storageGb = $this->parseCapacityGb($finalFacts['rec_storage_gb']);
            if ($storageGb === null) {
                $limitations[] = 'Hasil inferensi penyimpanan ('.(string) $finalFacts['rec_storage_gb'].') tidak dapat dijadikan batas kapasitas untuk pencocokan katalog.';
            } else {
                $requirements[] = [
                    'key' => 'storage_gb',
                    'label' => 'Penyimpanan',
                    'operator' => 'greater_than_or_equal',
                    'required' => $storageGb,
                    'required_label' => $this->formatCapacity($storageGb),
                    'source' => 'inference',
                    'provenance_source' => 'forward_chaining',
                    'conclusion_key' => 'rec_storage_gb',
                    'conclusion_value' => $finalFacts['rec_storage_gb'],
                    'supporting_rule_ids' => $supportingRuleIdsFor('rec_storage_gb'),
                    'source_label' => 'hasil inferensi (aturan)',
                ];
            }
        }

        // GPU: `rec_gpu` menyimpulkan kategori (dedicated/integrated).
        if (($recGpu = $finalFacts['rec_gpu'] ?? null) !== null && $recGpu !== '') {
            $category = (string) $recGpu;
            if (! in_array($category, ['dedicated', 'integrated'], true)) {
                $limitations[] = 'Hasil inferensi GPU ('.(string) $recGpu.') tidak dikenal sehingga atribut GPU tidak dapat dievaluasi pada katalog.';
            } else {
                $requirements[] = [
                    'key' => 'gpu',
                    'label' => 'GPU',
                    'operator' => 'gpu_category',
                    'required' => $category,
                    'required_label' => $category === 'dedicated' ? 'GPU diskret' : 'GPU terintegrasi',
                    'source' => 'inference',
                    'provenance_source' => 'forward_chaining',
                    'conclusion_key' => 'rec_gpu',
                    'conclusion_value' => $recGpu,
                    'supporting_rule_ids' => $supportingRuleIdsFor('rec_gpu'),
                    'source_label' => 'hasil inferensi (aturan)',
                ];
            }
        }

        // Berat maksimum: `rec_weight_kg` menyimpulkan batas berat (kg).
        // Portabilitas tinggi -> batas berat lebih kecil.
        if (isset($finalFacts['rec_weight_kg']) && $finalFacts['rec_weight_kg'] !== '') {
            $maxWeight = (float) $finalFacts['rec_weight_kg'];
            if ($maxWeight > 0) {
                $requirements[] = [
                    'key' => 'weight_kg',
                    'label' => 'Berat',
                    'operator' => 'less_than_or_equal',
                    'required' => $maxWeight,
                    'required_label' => $this->formatWeight($maxWeight),
                    'source' => 'inference',
                    'provenance_source' => 'forward_chaining',
                    'conclusion_key' => 'rec_weight_kg',
                    'conclusion_value' => $finalFacts['rec_weight_kg'],
                    'supporting_rule_ids' => $supportingRuleIdsFor('rec_weight_kg'),
                    'source_label' => 'hasil inferensi (aturan)',
                ];
            } else {
                $limitations[] = 'Hasil inferensi berat ('.(string) $finalFacts['rec_weight_kg'].') tidak valid sehingga atribut berat tidak dievaluasi.';
            }
        }

        // Baterai minimum: `rec_battery_wh` menyimpulkan kapasitas minimum (Wh).
        if (isset($finalFacts['rec_battery_wh']) && $finalFacts['rec_battery_wh'] !== '') {
            $minBattery = (float) $finalFacts['rec_battery_wh'];
            if ($minBattery > 0) {
                $requirements[] = [
                    'key' => 'battery_wh',
                    'label' => 'Baterai',
                    'operator' => 'greater_than_or_equal',
                    'required' => $minBattery,
                    'required_label' => $this->formatBattery($minBattery),
                    'source' => 'inference',
                    'provenance_source' => 'forward_chaining',
                    'conclusion_key' => 'rec_battery_wh',
                    'conclusion_value' => $finalFacts['rec_battery_wh'],
                    'supporting_rule_ids' => $supportingRuleIdsFor('rec_battery_wh'),
                    'source_label' => 'hasil inferensi (aturan)',
                ];
            } else {
                $limitations[] = 'Hasil inferensi baterai ('.(string) $finalFacts['rec_battery_wh'].') tidak valid sehingga atribut baterai tidak dievaluasi.';
            }
        }

        return ['requirements' => $requirements, 'limitations' => $limitations];
    }

    /**
     * Petakan kelas processor hasil inferensi ke tingkat keluarga.
     * kelas-dasar=1, kelas-menengah=2, kelas-tinggi=3.
     * Konsisten dengan classifyProcessorTier() (i3=1, i5=2, i7=3).
     */
    public function inferredProcessorTier(string $recValue): ?int
    {
        return match ($recValue) {
            'kelas-dasar' => 1,
            'kelas-menengah' => 2,
            'kelas-tinggi' => 3,
            default => null,
        };
    }

    /** Label kelas processor hasil inferensi. */
    public function inferredProcessorLabel(string $recValue): string
    {
        return match ($recValue) {
            'kelas-dasar' => 'Processor kelas dasar',
            'kelas-menengah' => 'Processor kelas menengah',
            'kelas-tinggi' => 'Processor kelas tinggi',
            default => $recValue,
        };
    }

    /**
     * Legacy compatibility adapter. Rule conditions are not catalog conclusions,
     * so this method never promotes them into candidate requirements.
     *
     * @return array{requirements: array, limitations: array}
     */
    public function purposeRequirements(string $usage): array
    {
        $hasUsageRule = Rule::query()
            ->where('is_active', true)
            ->whereHas('conditions', function ($query) use ($usage): void {
                $query->where('fact_key', 'usage')
                    ->where('operator', 'equals')
                    ->where('expected_value', json_encode($usage));
            })
            ->exists();

        if (! $hasUsageRule) {
            return [
                'requirements' => [],
                'limitations' => ["Kebutuhan {$usage}: tidak ada aturan khusus di basis pengetahuan, hanya persyaratan pilihan Anda yang dipakai."],
            ];
        }

        return [
            'requirements' => [],
            'limitations' => ["Kebutuhan {$usage}: kondisi rule bukan kesimpulan spesifikasi katalog; requirement dari purpose rule tidak dibuat."],
        ];
    }

    /**
     * Evaluasi boolean satu kandidat terhadap semua persyaratan.
     *
     * @param  LaptopSpec  $spec
     * @param  array  $built  hasil buildRequirements()
     * @param  array  $firedRules  nama rule yang terpicu (dihitung sekali di caller)
     * @return array{status: string, met: array, unmet: array, details: array}
     */
    public function evaluateCandidate($spec, array $built, array $inputFacts, array $firedRules = []): array
    {
        $requirements = $built['requirements'] ?? [];
        $limitations = $built['limitations'] ?? [];
        $inferenceComplete = $built['inference_status'] ?? null;

        $met = [];
        $unmet = [];
        $checked = [];
        $evaluatedCount = 0;

        foreach ($requirements as $req) {
            $result = $this->checkRequirement($spec, $req);
            $isEvaluated = $result['evaluated'] ?? true;
            if ($isEvaluated) {
                $evaluatedCount++;
            }
            $checked[] = [
                'key' => $req['key'],
                'label' => $req['label'],
                'required' => $req['required_label'] ?? (string) $req['required'],
                'actual' => $result['actual_label'],
                'passed' => $result['passed'],
                'evaluated' => $isEvaluated,
                'source' => $req['source'],
                'source_label' => $req['source_label'],
                'reason' => $result['reason'],
                'provenance_source' => $req['provenance_source'] ?? null,
                'conclusion_key' => $req['conclusion_key'] ?? null,
                'conclusion_value' => $req['conclusion_value'] ?? null,
                'supporting_rule_ids' => $req['supporting_rule_ids'] ?? [],
            ];
            // Requirement yang tidak dapat dievaluasi tidak dihitung sebagai
            // terpenuhi maupun gagal — dicatat sebagai keterbatasan.
            if (! $isEvaluated) {
                continue;
            }
            if ($result['passed']) {
                $met[] = $result['reason'];
            } else {
                $unmet[] = $result['reason'];
            }
        }

        // Aturan yang terpicu untuk fakta ini (dihitung sekali di caller).
        $fired = $firedRules;

        // Status `sesuai` HANYA bila persyaratan tersedia, minimal satu
        // persyaratan benar-benar dievaluasi, dan tidak ada yang gagal.
        // Requirements kosong / tidak dapat dievaluasi TIDAK dianggap
        // "semua terpenuhi".
        if ($inferenceComplete === 'incomplete_specifications') {
            $status = 'alternatif';
        } elseif (empty($requirements) || $evaluatedCount === 0) {
            $limitations[] = 'Tidak ada persyaratan yang dapat dievaluasi — status kandidat tidak dapat dipastikan dari data yang tersedia.';
            $status = 'alternatif';
        } elseif (! empty($unmet)) {
            $status = 'alternatif';
        } else {
            $status = 'sesuai';
        }

        if (in_array($inferenceComplete, ['no_matching_rules', 'partially_covered'], true) && empty($requirements)) {
            $status = 'alternatif';
        }

        $details = [
            'status' => $status,
            'requirements' => $checked,
            'met' => $met,
            'unmet' => $unmet,
            'limitations' => $limitations,
            'fired_rules' => $fired,
            'usage' => $inputFacts['usage'] ?? null,
            'price' => (float) $spec->price,
            'brand' => $spec->brand,
            'model' => $spec->model,
            // Kompatibilitas baca data lama: flag turunan boolean.
            'full_match' => $status === 'sesuai',
        ];

        return [
            'status' => $status,
            'met' => $met,
            'unmet' => $unmet,
            'details' => $details,
        ];
    }

    /**
     * Uji satu syarat terhadap satu laptop (boolean, tanpa skor).
     *
     * `evaluated` menandai apakah syarat benar-benar dapat dievaluasi
     * terhadap data yang tersedia (mis. requirement processor tanpa
     * required_tier tidak dianggap terpenuhi).
     *
     * @return array{passed: bool, evaluated: bool, reason: string, actual_label: string}
     */
    public function checkRequirement($spec, array $req): array
    {
        $key = $req['key'];
        $sourceLabel = $req['source_label'] ?? 'persyaratan';

        if ($key === 'processor') {
            $actual = $spec->processor;
            $actualTier = $this->classifyProcessorTier($actual);
            $reqTier = $req['required_tier'] ?? null;
            $reqLabel = (string) $req['required'];

            if ($reqTier === null) {
                return [
                    'passed' => true,
                    // Requirement tanpa required_tier TIDAK benar-benar dievaluasi:
                    // jangan dianggap memenuhi syarat.
                    'evaluated' => false,
                    'actual_label' => (string) $actual,
                    'reason' => "Processor {$actual}: kebutuhan tidak dapat diklasifikasikan ({$reqLabel}), tidak dijadikan syarat gagal ({$sourceLabel})",
                ];
            }
            if ($actualTier === null) {
                return [
                    'passed' => false,
                    'evaluated' => true,
                    'actual_label' => (string) $actual,
                    'reason' => "Processor {$actual}: tidak dapat diklasifikasikan, belum memenuhi minimum {$reqLabel} ({$sourceLabel})",
                ];
            }
            if ($actualTier >= $reqTier) {
                return [
                    'passed' => true,
                    'evaluated' => true,
                    'actual_label' => (string) $actual,
                    'reason' => "Processor terpenuhi ({$actual}, minimum {$reqLabel} — {$sourceLabel})",
                ];
            }

            return [
                'passed' => false,
                'evaluated' => true,
                'actual_label' => (string) $actual,
                'reason' => "Processor {$actual} di bawah minimum {$reqLabel} ({$sourceLabel})",
            ];
        }

        if ($key === 'ram_gb' || $key === 'storage_gb') {
            $label = $req['label'] ?? $key;
            $actualVal = $key === 'ram_gb' ? $spec->ram_gb : $spec->storage_gb;
            $actualGb = $this->parseCapacityGb($actualVal);
            $reqGb = (float) $req['required'];
            $reqLabel = $req['required_label'] ?? $this->formatCapacity($reqGb);
            $actualLabel = $actualGb === null ? 'tidak tercatat' : $this->formatCapacity($actualGb);

            $operator = $req['operator'] ?? 'greater_than_or_equal';
            $passed = $actualGb !== null && $this->matchCondition($actualGb, $operator, $reqGb);

            if ($passed) {
                return [
                    'passed' => true,
                    'evaluated' => true,
                    'actual_label' => $actualLabel,
                    'reason' => "{$label} terpenuhi ({$actualLabel}, minimum {$reqLabel} — {$sourceLabel})",
                ];
            }

            return [
                'passed' => false,
                'evaluated' => true,
                'actual_label' => $actualLabel,
                'reason' => "{$label} {$actualLabel} di bawah minimum {$reqLabel} ({$sourceLabel})",
            ];
        }

        if ($key === 'gpu') {
            $actual = (string) $spec->graphics;
            $actualCategory = $this->classifyGpuCategory($actual);
            $reqCategory = (string) $req['required'];
            $reqLabel = $req['required_label'] ?? $reqCategory;

            // Katalog tidak mencatat kategori GPU yang dapat dievaluasi.
            if ($actual === '' || $actualCategory === null) {
                return [
                    'passed' => false,
                    'evaluated' => true,
                    'actual_label' => 'tidak tercatat',
                    'reason' => "GPU {$actual} tidak dapat diklasifikasikan, belum dapat memenuhi {$reqLabel} ({$sourceLabel})",
                ];
            }

            if ($reqCategory === 'integrated' && $actualCategory === $reqCategory) {
                return [
                    'passed' => true,
                    'evaluated' => true,
                    'actual_label' => $actual,
                    'reason' => "GPU terpenuhi ({$actual}, kebutuhan {$reqLabel} — {$sourceLabel})",
                ];
            }
            if ($reqCategory === 'dedicated' && $actualCategory === 'dedicated') {
                return [
                    'passed' => true,
                    'evaluated' => true,
                    'actual_label' => $actual,
                    'reason' => "GPU dedicated terpenuhi ({$actual}, kebutuhan {$reqLabel} — {$sourceLabel})",
                ];
            }

            return [
                'passed' => false,
                'evaluated' => true,
                'actual_label' => $actual,
                'reason' => "GPU {$actual} belum memenuhi kebutuhan {$reqLabel} ({$sourceLabel})",
            ];
        }

        if ($key === 'weight_kg' || $key === 'battery_wh') {
            $label = $req['label'] ?? $key;
            $actualVal = $key === 'weight_kg' ? $spec->weight_kg : $spec->battery_wh;
            $operator = $req['operator'] ?? ($key === 'weight_kg' ? 'less_than_or_equal' : 'greater_than_or_equal');
            $required = (float) $req['required'];
            $requiredLabel = $req['required_label'] ?? (string) $required;

            // Data katalog tidak lengkap (mis. baterai null): jangan gagalkan
            // kandidat, tandai tidak dapat dievaluasi.
            if ($actualVal === null || $actualVal === '') {
                return [
                    'passed' => true,
                    'evaluated' => false,
                    'actual_label' => 'tidak tercatat',
                    'reason' => "{$label} tidak tercatat pada katalog, tidak dievaluasi ({$req['source_label']})",
                ];
            }

            $actual = (float) $actualVal;
            $actualLabel = $key === 'weight_kg' ? $this->formatWeight($actual) : $this->formatBattery($actual);
            $passed = $this->matchCondition($actual, $operator, $required);

            if ($passed) {
                return [
                    'passed' => true,
                    'evaluated' => true,
                    'actual_label' => $actualLabel,
                    'reason' => "{$label} terpenuhi ({$actualLabel}, syarat {$requiredLabel} — {$req['source_label']})",
                ];
            }

            return [
                'passed' => false,
                'evaluated' => true,
                'actual_label' => $actualLabel,
                'reason' => "{$label} {$actualLabel} tidak memenuhi syarat {$requiredLabel} ({$req['source_label']})",
            ];
        }

        return [
            'passed' => false,
            'evaluated' => false,
            'actual_label' => '-',
            'reason' => "Syarat {$key} tidak dikenal",
        ];
    }

    /**
     * Klasifikasi kategori GPU laptop dari teks `graphics`.
     *
     * - dedicated: nama keluarga NVIDIA GeForce/RTX/GTX atau AMD Radeon RX.
     * - integrated: Intel UHD/Iris, AMD Radeon Graphics tanpa seri RX visioned.
     * - Tak dikenal: nilai kosong atau pola di luar dua kategori -> null
     *   (atribut dilaporkan tidak dapat dievaluasi, bukan dianggap cocok).
     *
     * @return 'dedicated'|'integrated'|null
     */
    public function classifyGpuCategory($graphics): ?string
    {
        if (! is_string($graphics) || trim($graphics) === '') {
            return null;
        }
        $g = mb_strtolower(trim($graphics));

        $isDedicated =
            str_contains($g, 'nvidia')
            || str_contains($g, 'geforce')
            || str_contains($g, 'rtx')
            || str_contains($g, 'gtx')
            // AMD diskret (bukan "AMD Radeon Graphics" bawaan CPU).
            || preg_match('/radeon\s*rx/', $g) === 1;

        if ($isDedicated) {
            return 'dedicated';
        }

        $isIntegrated =
            str_contains($g, 'intel')
            || str_contains($g, 'uhd')
            || str_contains($g, 'iris')
            || str_contains($g, 'radeon');

        if ($isIntegrated) {
            return 'integrated';
        }

        return null;
    }

    /**
     * Nama rule aktif yang terpicu oleh fakta input (untuk alasan tampilan).
     */
    public function firedRuleNames(array $inputFacts): array
    {
        $rules = Rule::where('is_active', true)->with('conditions')->get();
        $names = [];

        foreach ($rules as $rule) {
            $ok = true;
            foreach ($rule->conditions as $cond) {
                // Syarat rule diuji ke fakta input pengguna.
                if (! array_key_exists($cond->fact_key, $inputFacts)) {
                    $ok = false;
                    break;
                }
                if (! $this->matchCondition($inputFacts[$cond->fact_key], $cond->operator, $cond->expected_value)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $names[] = $rule->name;
            }
        }

        return $names;
    }

    private function formatCapacity(float $gb): string
    {
        $label = rtrim(rtrim(number_format($gb, 2, '.', ''), '0'), '.');

        return "{$label} GB";
    }

    /** Format berat maksimum (kg) untuk tampilan requirement. */
    private function formatWeight(float $kg): string
    {
        $label = rtrim(rtrim(number_format($kg, 2, '.', ''), '0'), '.');

        return "{$label} kg";
    }

    /** Format kapasitas baterai minimum (Wh) untuk tampilan requirement. */
    private function formatBattery(float $wh): string
    {
        $label = rtrim(rtrim(number_format($wh, 2, '.', ''), '0'), '.');

        return "{$label} Wh";
    }

    /**
     * Klasifikasi tingkat keluarga processor untuk prototipe.
     * Tingkat 1: i3 / Ryzen 3. Tingkat 2: i5 / Ryzen 5. Tingkat 3: i7 / Ryzen 7.
     * Tidak dikenal / kosong => null (bukan asumsi tingkat tertentu).
     */
    public function classifyProcessorTier($processor): ?int
    {
        if (! is_string($processor) || trim($processor) === '') {
            return null;
        }
        $p = mb_strtolower(trim($processor));

        $has7 = preg_match('/\bi7\b/', $p) === 1 || preg_match('/ryzen\s*7/', $p) === 1;
        $has5 = preg_match('/\bi5\b/', $p) === 1 || preg_match('/ryzen\s*5/', $p) === 1;
        $has3 = preg_match('/\bi3\b/', $p) === 1 || preg_match('/ryzen\s*3/', $p) === 1;

        if ($has7) {
            return 3;
        }
        if ($has5) {
            return 2;
        }
        if ($has3) {
            return 1;
        }

        return null;
    }

    /**
     * Normalisasi kapasitas ke GB. Dukung angka polos (GB), "GB", "TB", "MB".
     */
    public function parseCapacityGb($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }

        $v = mb_strtolower(trim($value));
        if ($v === '') {
            return null;
        }

        if (! preg_match('/^([\d.,\s]+)\s*(tb|gb|mb)?$/', $v, $m)) {
            return null;
        }

        $num = (float) str_replace([' ', ','], '', $m[1]);
        // Sisa titik sebagai pemisah ribuan bila tidak ada desimal jelas:
        // "512" tetap 512; dukung "1.5" sebagai desimal.
        if (substr_count($m[1], '.') > 1) {
            $num = (float) str_replace('.', '', $m[1]);
        }

        $unit = $m[2] ?? 'gb';

        return match ($unit) {
            'tb' => $num * 1024,
            'mb' => $num / 1024,
            default => $num,
        };
    }

    /**
     * Parse budget_range mentah menjadi batas atas harga (hard constraint).
     *
     * Format input aplikasi (lihat DiagnosticSession/Create.vue):
     * - "< 10000000"            -> harga harus < 10000000
     * - "10000000 - 15000000"   -> 10000000 <= harga <= 15000000
     * - "> 15000000"            -> harga harus > 15000000
     *
     * Didukung juga varian "<= X", ">= X", dan angka polos "X"
     * (diperlakukan sebagai batas atas <= X) agar konsisten bila input
     * memakai operator perbandingan.
     *
     * @return array{operator: string, value: float}|array{min: float, max: float}|null
     */
    private function compareBudgetValue($actualValue, $expectedValue, string $operator): ?bool
    {
        if (! is_string($actualValue) || ! is_numeric($expectedValue)) {
            return null;
        }

        $constraint = $this->parseBudgetConstraint($actualValue);
        if ($constraint === null) {
            return null;
        }

        $limit = (float) $expectedValue;
        if (isset($constraint['min'], $constraint['max'])) {
            return match ($operator) {
                'greater_than' => $constraint['min'] > $limit,
                'greater_than_or_equal' => $constraint['min'] >= $limit,
                'less_than' => $constraint['max'] < $limit,
                'less_than_or_equal' => $constraint['max'] <= $limit,
                default => null,
            };
        }

        return match ([$operator, $constraint['operator']]) {
            ['greater_than', '>'], ['greater_than_or_equal', '>='] => $constraint['value'] > $limit,
            ['greater_than', '>='], ['greater_than_or_equal', '>'], ['greater_than_or_equal', '>='] => $constraint['value'] >= $limit,
            ['less_than', '<'], ['less_than_or_equal', '<='] => $constraint['value'] < $limit,
            ['less_than', '<='], ['less_than_or_equal', '<'], ['less_than_or_equal', '<='] => $constraint['value'] <= $limit,
            default => null,
        };
    }

    private function budgetValuesEqual($actualValue, $expectedValue): bool
    {
        if (! is_string($actualValue) || ! is_string($expectedValue)) {
            return false;
        }

        $actualConstraint = $this->parseBudgetConstraint($actualValue);
        $expectedConstraint = $this->parseBudgetConstraint($expectedValue);

        return $actualConstraint !== null && $actualConstraint === $expectedConstraint;
    }

    private function isBudgetComparison($actualValue, $expectedValue, string $operator): bool
    {
        return is_string($actualValue)
            && $this->parseBudgetConstraint($actualValue) !== null
            && is_numeric($expectedValue)
            && in_array($operator, ['greater_than', 'greater_than_or_equal', 'less_than', 'less_than_or_equal'], true);
    }

    private function parseBudgetNumber(string $value): ?float
    {
        $digits = preg_replace('/[.,]/', '', $value);

        return $digits !== null && $digits !== '' ? (float) $digits : null;
    }

    public function parseBudgetConstraint(string $budgetRange): ?array
    {
        $raw = trim($budgetRange);

        // Rentang "min - max".
        if (preg_match('/^([\d.,]+)\s*-\s*([\d.,]+)$/', $raw, $m)) {
            $min = $this->parseBudgetNumber($m[1]);
            $max = $this->parseBudgetNumber($m[2]);
            if ($min === null || $max === null || $min > $max) {
                return null;
            }

            return ['min' => $min, 'max' => $max];
        }

        // Operator perbandingan di depan angka: <, <=, >, >=.
        if (preg_match('/^(<=|>=|<|>)\s*([\d.,]+)$/', $raw, $m)) {
            $value = $this->parseBudgetNumber($m[2]);
            if ($value === null) {
                return null;
            }

            return ['operator' => $m[1], 'value' => $value];
        }

        // Angka polos: perlakukan sebagai batas atas (<= nilai).
        if (preg_match('/^([\d.,]+)$/', $raw, $m)) {
            $value = $this->parseBudgetNumber($m[1]);
            if ($value === null) {
                return null;
            }

            return ['operator' => '<=', 'value' => $value];
        }

        return null;
    }

    /**
     * Check if laptop price matches budget range (hard constraint).
     *
     * @param  mixed  $price
     */
    public function matchBudgetRange($price, string $budgetRange): bool
    {
        if (! is_numeric($price)) {
            return false;
        }

        $priceValue = (float) $price;
        $constraint = $this->parseBudgetConstraint($budgetRange);

        if ($constraint === null) {
            return false;
        }

        if (isset($constraint['min'], $constraint['max'])) {
            return $priceValue >= $constraint['min'] && $priceValue <= $constraint['max'];
        }

        return match ($constraint['operator']) {
            '<' => $priceValue < $constraint['value'],
            '<=' => $priceValue <= $constraint['value'],
            '>' => $priceValue > $constraint['value'],
            '>=' => $priceValue >= $constraint['value'],
            default => false,
        };
    }

    /**
     * Simpan rekomendasi tanpa skor.
     *
     * Diagnosis baru: `match_score` NULL, `sessions.score` NULL.
     * Status kesesuaian + syarat terpenuhi/gagal disimpan di
     * `match_reason` / `match_details`. Data lama tidak diubah.
     *
     * Hanya menghapus rekomendasi milik sesi ini; sesi lama tidak diubah.
     *
     * @param  array  $candidates  ['spec_id' => ['status'=>string,'matches'=>[],'unmet'=>[],'details'=>[]]]
     */
    public function saveRecommendations(DiagnosticSession $session, array $candidates): void
    {
        DB::table('recommendations')->where('diagnostic_session_id', $session->id)->delete();

        $rank = 1;
        foreach ($candidates as $specId => $data) {
            $status = $data['status'] ?? 'alternatif';
            $met = $data['matches'] ?? [];
            $unmet = $data['unmet'] ?? [];

            $parts = [];
            if (! empty($met)) {
                $parts[] = 'Terpenuhi: '.implode('; ', $met);
            }
            if (! empty($unmet)) {
                $parts[] = 'Belum terpenuhi: '.implode('; ', $unmet);
            }
            $matchReason = ! empty($parts)
                ? ($status === 'sesuai' ? 'Memenuhi semua persyaratan. ' : 'Alternatif dengan kompromi. ').implode('. ', $parts)
                : ($status === 'sesuai' ? 'Memenuhi semua persyaratan.' : 'Alternatif dengan kompromi.');

            // Kolom match_reason varchar(255) — amankan agar tidak error
            // di MySQL/PostgreSQL. Alasan lengkap tetap utuh di match_details.
            if (mb_strlen($matchReason) > 255) {
                $matchReason = rtrim(mb_substr($matchReason, 0, 252)).'...';
            }

            $details = $data['details'] ?? [];
            $details['status'] = $status;
            $details['matches'] = $met;
            $details['unmet'] = $unmet;
            // Kompatibilitas baca data lama.
            $details['full_match'] = $status === 'sesuai';

            DB::table('recommendations')->insert([
                'diagnostic_session_id' => $session->id,
                'laptop_spec_id' => $specId,
                'rank' => $rank++,
                'match_reason' => $matchReason,
                'match_score' => null,
                'match_details' => json_encode($details),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
