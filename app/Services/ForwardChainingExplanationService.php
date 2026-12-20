<?php

namespace App\Services;

use App\Models\Rule;

class ForwardChainingExplanationService
{
    /**
     * Build requirement explanations only from recorded contributors matching final facts.
     *
     * @return array<int, array{key: string, label: string, value: mixed, source: string, explanations: array<int, array{rule: string, reason: string}>}>
     */
    public function forInferenceResult(array $inferenceResult): array
    {
        $finalFacts = $inferenceResult['final_facts'] ?? [];
        $provenanceFacts = $inferenceResult['internal_provenance']['facts'] ?? [];
        $firedIds = array_values(array_unique(array_map('intval', $inferenceResult['matched_rule_ids'] ?? [])));

        if ($firedIds === [] || $provenanceFacts === []) {
            return [];
        }

        $rules = Rule::query()->whereIn('id', $firedIds)->get()->keyBy(fn (Rule $rule): int => (int) $rule->id);
        $explanations = [];

        foreach (['rec_processor', 'rec_ram_gb', 'rec_storage_gb', 'rec_gpu', 'rec_weight_kg', 'rec_battery_wh'] as $factKey) {
            $provenance = $provenanceFacts[$factKey] ?? null;
            if (! is_array($provenance)
                || ! array_key_exists($factKey, $finalFacts)
                || ! array_key_exists('final_value', $provenance)
                || $provenance['final_value'] != $finalFacts[$factKey]) {
                continue;
            }

            $items = [];
            foreach ($provenance['supporting_rule_ids'] ?? [] as $ruleId) {
                $ruleId = (int) $ruleId;
                $rule = $rules->get($ruleId);
                if (! $rule) {
                    continue;
                }

                $contribution = collect($provenance['contributions'] ?? [])->first(
                    fn (array $item): bool => (int) ($item['rule_id'] ?? 0) === $ruleId
                        && in_array($item['merge_outcome'] ?? null, ['written', 'same_value'], true)
                        && ($item['resulting_value'] ?? null) == $finalFacts[$factKey]
                );
                if (! $contribution) {
                    continue;
                }

                $conditionTexts = collect($contribution['matched_conditions'] ?? [])
                    ->filter(fn ($condition): bool => is_array($condition) && isset($condition['fact_key'], $condition['operator']))
                    ->map(fn (array $condition): string => $this->conditionText(
                        (string) $condition['fact_key'],
                        (string) $condition['operator'],
                        $condition['expected_value'] ?? null,
                    ))
                    ->values()
                    ->all();

                $items[] = [
                    'rule' => $rule->name,
                    'reason' => $conditionTexts === []
                        ? 'Kondisi pemicu tidak tersedia pada data sesi.'
                        : 'Kondisi terpenuhi: '.implode('; ', $conditionTexts),
                ];
            }

            if ($items !== []) {
                $explanations[] = [
                    'key' => $this->requirementKey($factKey),
                    'label' => $this->requirementLabel($factKey),
                    'value' => $finalFacts[$factKey],
                    'source' => 'forward_chaining',
                    'explanations' => $items,
                ];
            }
        }

        return $explanations;
    }

    private function conditionText(string $key, string $operator, mixed $expected): string
    {
        $operatorLabel = match ($operator) {
            'equals' => 'sama dengan',
            'not_equals' => 'bukan',
            'greater_than' => 'lebih dari',
            'greater_than_or_equal' => 'minimal',
            'less_than' => 'kurang dari',
            'less_than_or_equal' => 'maksimal',
            'contains' => 'memuat',
            'contains_all' => 'memuat semua',
            'in' => 'termasuk salah satu',
            'not_in' => 'tidak termasuk',
            default => $operator,
        };
        $factLabel = match ($key) {
            'usage' => 'Kebutuhan penggunaan',
            'application' => 'Aplikasi',
            'secondary_needs' => 'Kebutuhan tambahan',
            'budget_range', 'budget' => 'Anggaran',
            'ram_gb' => 'RAM pilihan',
            'storage_gb' => 'Penyimpanan pilihan',
            'processor' => 'Processor pilihan',
            default => str_replace('_', ' ', $key),
        };
        $value = is_array($expected) ? implode(', ', array_map('strval', $expected)) : (string) $expected;

        return $factLabel.' '.$operatorLabel.' '.$value;
    }

    private function requirementKey(string $factKey): string
    {
        return match ($factKey) {
            'rec_gpu' => 'gpu',
            'rec_weight_kg' => 'weight_kg',
            'rec_battery_wh' => 'battery_wh',
            default => substr($factKey, 4),
        };
    }

    private function requirementLabel(string $factKey): string
    {
        return match ($factKey) {
            'rec_processor' => 'Processor',
            'rec_ram_gb' => 'RAM',
            'rec_storage_gb' => 'Penyimpanan',
            'rec_gpu' => 'Graphics',
            'rec_weight_kg' => 'Berat',
            'rec_battery_wh' => 'Baterai',
        };
    }
}
