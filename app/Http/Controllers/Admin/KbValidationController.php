<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rule;

/**
 * Validasi Knowledge Base (read-only).
 *
 * Memeriksa data rule terhadap kontrak operator yang benar-benar didukung
 * ForwardChainingService::matchCondition() dan tipe nilai yang dipakai.
 */
class KbValidationController extends Controller
{
    /** Operator yang didukung matchCondition(). */
    private const OPERATORS = [
        'equals',
        'not_equals',
        'greater_than',
        'greater_than_or_equal',
        'less_than',
        'less_than_or_equal',
        'in',
        'contains_all',
        'not_in',
        'contains',
        'null',
        'not_null',
    ];

    /** Operator yang membutuhkan expected_value berupa array. */
    private const ARRAY_OPERATORS = ['in', 'contains_all', 'not_in'];

    /** Operator yang tidak membutuhkan expected_value. */
    private const NULL_OPERATORS = ['null', 'not_null'];

    /** Fact key yang dikenal dari wizard konsultasi + hasil inferensi. */
    private const KNOWN_FACT_KEYS = [
        'usage',
        'budget_range',
        'brand',
        'portability',
        'application',
        'secondary_needs',
        'usage_intensity',
        'graphics_need',
        'multitasking',
        'rec_processor',
        'rec_ram_gb',
        'rec_storage_gb',
        'rec_gpu',
        'rec_weight_kg',
        'rec_battery_wh',
        'laptop_category',
        // Fact key lama / persyaratan katalog yang masih dipakai rule.
        'processor',
        'ram_gb',
        'storage_gb',
    ];

    /** Kode kesimpulan yang dikonsumsi engine atau metadata yang sah. */
    private const KNOWN_CONCLUSION_CODES = [
        'rec_processor',
        'rec_ram_gb',
        'rec_storage_gb',
        'rec_gpu',
        'rec_weight_kg',
        'rec_battery_wh',
        'laptop_category',
        'brand_preference',
        'weight_preference',
        // Kode demo/legacy (bukan kontrak engine utama).
        'use_case',
        'usage_target',
        'ram_minimum',
        'storage_minimum',
        'battery_minimum',
        'graphics_required',
    ];

    /** Nilai yang sah untuk kode kesimpulan kategorikal. */
    private const CONCLUSION_VALUE_RULES = [
        'rec_processor' => ['kelas-dasar', 'kelas-menengah', 'kelas-tinggi'],
        'rec_gpu' => ['dedicated', 'integrated'],
    ];

    /** Kode kesimpulan yang nilainya harus numerik. */
    private const NUMERIC_CONCLUSION_CODES = [
        'rec_ram_gb',
        'rec_storage_gb',
        'rec_weight_kg',
        'rec_battery_wh',
        'ram_minimum',
        'storage_minimum',
        'battery_minimum',
    ];

    public function index()
    {
        $rules = Rule::with(['conditions', 'conclusions'])
            ->orderByDesc('priority')
            ->get();

        $issues = [];
        $signatures = [];

        foreach ($rules as $rule) {
            $ruleIssues = [];

            if (! $rule->is_active) {
                $ruleIssues[] = $this->issue('info', 'Rule nonaktif; tidak ikut inferensi.');
            }

            if ($rule->conditions->isEmpty()) {
                $ruleIssues[] = $this->issue('warning', 'Rule tidak memiliki kondisi sehingga selalu terpicu.');
            }

            if ($rule->conclusions->isEmpty()) {
                $ruleIssues[] = $this->issue('error', 'Rule tidak memiliki kesimpulan.');
            }

            $signatureParts = [];
            $conclusionParts = [];

            foreach ($rule->conditions as $condition) {
                $key = $condition->fact_key;
                $operator = $condition->operator;
                $expected = $condition->expected_value;

                if (! is_string($key) || trim($key) === '') {
                    $ruleIssues[] = $this->issue('error', 'Condition memiliki fact key kosong.', $condition->id);

                    continue;
                }

                if (! in_array($key, self::KNOWN_FACT_KEYS, true)) {
                    $ruleIssues[] = $this->issue('warning', "Fact key '{$key}' tidak dikenal wizard/inferensi.", $condition->id);
                }

                if (! in_array($operator, self::OPERATORS, true)) {
                    $ruleIssues[] = $this->issue('error', "Operator '{$operator}' tidak didukung matchCondition().", $condition->id);
                }

                if (in_array($operator, self::ARRAY_OPERATORS, true) && ! is_array($expected)) {
                    $ruleIssues[] = $this->issue('error', "Operator '{$operator}' membutuhkan expected_value berupa array.", $condition->id);
                }

                if (! in_array($operator, self::ARRAY_OPERATORS, true)
                    && ! in_array($operator, self::NULL_OPERATORS, true)
                    && is_array($expected)) {
                    $ruleIssues[] = $this->issue('warning', "Operator '{$operator}' menerima array; matchCondition() membandingkan sebagai scalar.", $condition->id);
                }

                if ($operator === 'contains' && is_array($expected)) {
                    $ruleIssues[] = $this->issue('error', "Operator 'contains' tidak mendukung array (hanya string).", $condition->id);
                }

                $signatureParts[] = $key.'|'.$operator.'|'.json_encode($expected);
            }

            // Validasi kesimpulan terhadap kontrak ForwardChainingService.
            foreach ($rule->conclusions as $conclusion) {
                $code = $conclusion->conclusion_code;
                $value = $conclusion->conclusion_value;

                if (! is_string($code) || trim($code) === '') {
                    $ruleIssues[] = $this->issue('error', 'Kesimpulan memiliki conclusion_code kosong.', $conclusion->id);

                    continue;
                }

                if (! in_array($code, self::KNOWN_CONCLUSION_CODES, true)) {
                    $ruleIssues[] = $this->issue('warning', "Kode kesimpulan '{$code}' tidak dikonsumsi engine.", $conclusion->id);
                }

                if ($value === null || $value === '' || (is_array($value) && $value === [])) {
                    $ruleIssues[] = $this->issue('error', "Kesimpulan '{$code}' tidak memiliki nilai.", $conclusion->id);

                    continue;
                }

                if (isset(self::CONCLUSION_VALUE_RULES[$code])
                    && ! in_array((string) $value, self::CONCLUSION_VALUE_RULES[$code], true)) {
                    $allowed = implode(', ', self::CONCLUSION_VALUE_RULES[$code]);
                    $ruleIssues[] = $this->issue('error', "Nilai '{$value}' tidak dikenal untuk '{$code}' (harus salah satu: {$allowed}).", $conclusion->id);
                }

                if (in_array($code, self::NUMERIC_CONCLUSION_CODES, true) && ! is_numeric($value)) {
                    $ruleIssues[] = $this->issue('error', "Nilai '{$value}' untuk '{$code}' harus numerik.", $conclusion->id);
                }

                $conclusionParts[] = $code.'|'.json_encode($value);
            }

            // Signature mencakup kondisi DAN kesimpulan. Dua rule dengan kondisi
            // sama tetapi kesimpulan berbeda BUKAN duplikat — keduanya
            // menyumbang fakta berbeda.
            $signature = implode('&&', $signatureParts);
            if ($conclusionParts !== []) {
                // Urutan kesimpulan tidak relevan: samakan sebelum dibandingkan.
                sort($conclusionParts);
                $signature .= '=>'.implode('&&', $conclusionParts);
            }
            if ($signature !== '') {
                if (isset($signatures[$signature])) {
                    $ruleIssues[] = $this->issue('warning', "Kondisi identik dengan rule '{$signatures[$signature]}'.");
                } else {
                    $signatures[$signature] = $rule->name;
                }
            }

            if ($ruleIssues !== []) {
                $issues[] = [
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'description' => $rule->description,
                    'priority' => $rule->priority,
                    'is_active' => $rule->is_active,
                    'conditions' => $rule->conditions->map(fn ($condition) => [
                        'fact_key' => $condition->fact_key,
                        'operator' => $condition->operator,
                        'expected_value' => $condition->expected_value,
                    ])->values(),
                    'conclusions' => $rule->conclusions->map(fn ($conclusion) => [
                        'conclusion_code' => $conclusion->conclusion_code,
                        'conclusion_value' => $conclusion->conclusion_value,
                        'confidence' => $conclusion->confidence,
                    ])->values(),
                    'issues' => $ruleIssues,
                ];
            }
        }

        $allIssues = collect($issues)->flatMap(fn ($row) => $row['issues']);

        return inertia('Admin/KbValidation/Index', [
            'summary' => [
                'total_rules' => $rules->count(),
                'active_rules' => $rules->where('is_active', true)->count(),
                'rules_with_issues' => count($issues),
                'errors' => $allIssues->where('level', 'error')->count(),
                'warnings' => $allIssues->where('level', 'warning')->count(),
                'info' => $allIssues->where('level', 'info')->count(),
            ],
            'issues' => $issues,
            'rules' => $rules->map(fn ($rule) => [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'description' => $rule->description,
                'priority' => $rule->priority,
                'is_active' => $rule->is_active,
                'conditions' => $rule->conditions->map(fn ($condition) => [
                    'fact_key' => $condition->fact_key,
                    'operator' => $condition->operator,
                    'expected_value' => $condition->expected_value,
                ])->values(),
                'conclusions' => $rule->conclusions->map(fn ($conclusion) => [
                    'conclusion_code' => $conclusion->conclusion_code,
                    'conclusion_value' => $conclusion->conclusion_value,
                    'confidence' => $conclusion->confidence,
                ])->values(),
            ])->values(),
        ]);
    }

    private function issue(string $level, string $message, ?int $conditionId = null): array
    {
        return [
            'level' => $level,
            'message' => $message,
            'condition_id' => $conditionId,
        ];
    }
}
