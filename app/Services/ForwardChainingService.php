<?php

namespace App\Services;

use App\Models\DiagnosticSession;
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

    /**
     * Evaluate a single rule against current facts.
     * All conditions use AND logic.
     *
     * @param Rule $rule
     * @param array $facts ['key' => 'value']
     * @return bool
     */
    public function evaluateRule(Rule $rule, array $facts): bool
    {
        $conditions = $rule->conditions()->get();

        foreach ($conditions as $condition) {
            if (!isset($facts[$condition->fact_key])) {
                return false;
            }

            $actualValue = $facts[$condition->fact_key];
            $expectedValue = $condition->expected_value;

            if (!$this->matchCondition($actualValue, $condition->operator, $expectedValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Match a single condition.
     *
     * @param mixed $actualValue
     * @param string $operator
     * @param mixed $expectedValue
     * @return bool
     */
    private function matchCondition($actualValue, string $operator, $expectedValue): bool
    {
        return match ($operator) {
            'equals' => $actualValue == $expectedValue,
            'not_equals' => $actualValue != $expectedValue,
            'greater_than' => $actualValue > $expectedValue,
            'greater_than_or_equal' => $actualValue >= $expectedValue,
            'less_than' => $actualValue < $expectedValue,
            'less_than_or_equal' => $actualValue <= $expectedValue,
            'in' => is_array($expectedValue) && in_array($actualValue, $expectedValue),
            'not_in' => is_array($expectedValue) && !in_array($actualValue, $expectedValue),
            'contains' => is_string($actualValue) && is_string($expectedValue) && strpos($actualValue, $expectedValue) !== false,
            'null' => $actualValue === null,
            'not_null' => $actualValue !== null,
            default => false,
        };
    }

    /**
     * Infer conclusions from rules using forward chaining.
     * Process rules in priority DESC order.
     * Stop if max iterations reached or no new facts inferred.
     *
     * @param DiagnosticSession $session
     * @return array ['inference_log' => [], 'final_facts' => []]
     */
    public function infer(DiagnosticSession $session): array
    {
        $facts = $this->flattenFacts($session->input_facts);
        $inferenceLog = [];
        $activatedRules = [];
        $iteration = 0;

        // Get active rules ordered by priority DESC
        $rules = Rule::where('is_active', true)
            ->orderBy('priority', 'desc')
            ->get();

        while ($iteration < self::MAX_ITERATIONS) {
            $iteration++;
            $newFacts = [];
            $ruleApplied = false;

            foreach ($rules as $rule) {
                // Skip if rule already activated (anti-loop)
                if (isset($activatedRules[$rule->id])) {
                    continue;
                }

                if ($this->evaluateRule($rule, $facts)) {
                    // Mark as activated
                    $activatedRules[$rule->id] = true;

                    // Apply conclusions to facts
                    $conclusions = $rule->conclusions()->get();
                    foreach ($conclusions as $conclusion) {
                        $key = $conclusion->conclusion_code;
                        $value = $conclusion->conclusion_value;

                        $facts[$key] = $value;
                        $newFacts[$key] = $value;
                    }

                    $ruleApplied = true;

                    $inferenceLog[] = [
                        'rule_id' => $rule->id,
                        'rule_name' => $rule->name,
                        'applied_at' => now()->toISOString(),
                        'new_facts' => $newFacts,
                    ];
                }
            }

            // Stop if no new facts inferred
            if (!$ruleApplied) {
                break;
            }
        }

        $session->inference_result = [
            'log' => $inferenceLog,
            'final_facts' => $facts,
            'iterations' => $iteration,
        ];
        $session->save();

        return [
            'inference_log' => $inferenceLog,
            'final_facts' => $facts,
        ];
    }

    /**
     * Flatten nested input facts to single level.
     * Example: ['spec' => ['cpu' => 'Intel']] -> ['spec.cpu' => 'Intel']
     *
     * @param array $inputFacts
     * @param string $prefix
     * @return array
     */
    private function flattenFacts(array $inputFacts, string $prefix = ''): array
    {
        $flat = [];

        foreach ($inputFacts as $key => $value) {
            $flatKey = $prefix ? "{$prefix}.{$key}" : $key;

            if (is_array($value)) {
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
     * @param DiagnosticSession $session
     * @return array ['spec_id' => ['laptop_spec_id'=>int,'status'=>string,'matches'=>[],'unmet'=>[],'details'=>[]]]
     */
    public function generateRecommendations(DiagnosticSession $session): array
    {
        $inputFacts = $session->input_facts ?? [];
        $specs = \App\Models\LaptopSpec::where('is_active', true)->get();

        $budgetRange = $inputFacts['budget_range'] ?? null;

        $requirements = $this->buildRequirements($inputFacts);

        // Aturan yang terpicu oleh fakta input dihitung sekali untuk semua
        // kandidat (sumber alasan, bukan skor).
        $firedRules = $this->firedRuleNames($inputFacts);

        $full = [];
        $alternatives = [];

        foreach ($specs as $spec) {
            // Gerbang wajib: di luar anggaran -> buang.
            if ($budgetRange !== null && !$this->matchBudgetRange($spec->price, $budgetRange)) {
                continue;
            }

            $evaluation = $this->evaluateCandidate($spec, $requirements, $inputFacts, $firedRules);

            $row = [
                'laptop_spec_id' => $spec->id,
                'status' => $evaluation['status'],
                'matches' => $evaluation['met'],
                'unmet' => $evaluation['unmet'],
                'details' => $evaluation['details'],
                '_sort_price' => (float) $spec->price,
                '_sort_brand' => mb_strtolower((string) $spec->brand),
                '_sort_model' => mb_strtolower((string) $spec->model),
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

        foreach ($ordered as $id => $row) {
            unset($ordered[$id]['_sort_price'], $ordered[$id]['_sort_brand'], $ordered[$id]['_sort_model']);
        }

        return $ordered;
    }

    /**
     * Susun daftar persyaratan minimum dari input + basis pengetahuan.
     *
     * - Input eksplisit: processor (tier), ram_gb, storage_gb.
     * - Rule: syarat atribut laptop yang benar-benar ada pada rule dengan
     *   usage yang sama (mis. ram_gb >= 16 pada Programming / Content Creation).
     *   Rule tanpa syarat atribut laptop (kuliah, gaming, portable, brand)
     *   TIDAK dijadikan persyaratan — dilaporkan sebagai keterbatasan.
     *
     * @return array{requirements: array, limitations: array}
     */
    public function buildRequirements(array $inputFacts): array
    {
        $requirements = [];
        $limitations = [];

        if (isset($inputFacts['processor']) && is_string($inputFacts['processor']) && trim($inputFacts['processor']) !== '') {
            $tier = $this->classifyProcessorTier($inputFacts['processor']);
            $requirements[] = [
                'key' => 'processor',
                'label' => 'Processor',
                'operator' => 'tier_gte',
                'required' => trim($inputFacts['processor']),
                'required_tier' => $tier,
                'source' => 'input',
                'source_label' => 'pilihan Anda',
            ];
        }

        if (isset($inputFacts['ram_gb']) && $this->parseCapacityGb($inputFacts['ram_gb']) !== null) {
            $req = $this->parseCapacityGb($inputFacts['ram_gb']);
            $requirements[] = [
                'key' => 'ram_gb',
                'label' => 'RAM',
                'operator' => 'greater_than_or_equal',
                'required' => $req,
                'required_label' => $this->formatCapacity($req),
                'source' => 'input',
                'source_label' => 'pilihan Anda',
            ];
        }

        if (isset($inputFacts['storage_gb']) && $this->parseCapacityGb($inputFacts['storage_gb']) !== null) {
            $req = $this->parseCapacityGb($inputFacts['storage_gb']);
            $requirements[] = [
                'key' => 'storage_gb',
                'label' => 'Penyimpanan',
                'operator' => 'greater_than_or_equal',
                'required' => $req,
                'required_label' => $this->formatCapacity($req),
                'source' => 'input',
                'source_label' => 'pilihan Anda',
            ];
        }

        // Syarat dari basis pengetahuan untuk usage ini.
        $usage = $inputFacts['usage'] ?? null;
        if (is_string($usage) && trim($usage) !== '') {
            $usage = trim($usage);
            $purposeReqs = $this->purposeRequirements($usage);
            foreach ($purposeReqs['requirements'] as $pr) {
                $requirements[] = $pr;
            }
            foreach ($purposeReqs['limitations'] as $lim) {
                $limitations[] = $lim;
            }
        }

        return [
            'requirements' => $requirements,
            'limitations' => $limitations,
        ];
    }

    /**
     * Ambil syarat atribut laptop dari rule untuk satu usage.
     * Hanya kondisi yang memetakan ke kolom laptop (ram_gb, storage_gb,
     * processor) yang dipakai. Kondisi usage/budget dikecualikan karena
     * usage memilih rule dan budget sudah jadi gerbang.
     *
     * @return array{requirements: array, limitations: array}
     */
    public function purposeRequirements(string $usage): array
    {
        $applicable = Rule::where('is_active', true)
            ->whereHas('conditions', function ($q) {
                $q->where('fact_key', 'usage')->where('operator', 'equals');
            })
            ->with('conditions')
            ->get()
            ->filter(function ($rule) use ($usage) {
                foreach ($rule->conditions as $c) {
                    if ($c->fact_key === 'usage' && $c->operator === 'equals'
                        && (string) $c->expected_value === $usage) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        if ($applicable->isEmpty()) {
            return [
                'requirements' => [],
                'limitations' => ["Kebutuhan {$usage}: tidak ada aturan khusus di basis pengetahuan, hanya persyaratan pilihan Anda yang dipakai."],
            ];
        }

        $requirements = [];
        $hasVerifiable = false;

        foreach ($applicable as $rule) {
            foreach ($rule->conditions as $cond) {
                if (in_array($cond->fact_key, self::PURPOSE_EXCLUDED_KEYS, true)) {
                    continue;
                }
                // Hanya atribut laptop yang dikenal.
                if (!in_array($cond->fact_key, ['ram_gb', 'storage_gb', 'processor'], true)) {
                    continue;
                }
                $hasVerifiable = true;

                if ($cond->fact_key === 'processor') {
                    $requirements[] = [
                        'key' => 'processor',
                        'label' => 'Processor',
                        'operator' => 'tier_gte',
                        'required' => (string) $cond->expected_value,
                        'required_tier' => $this->classifyProcessorTier($cond->expected_value),
                        'source' => 'rule:'.$rule->name,
                        'source_label' => 'aturan '.$rule->name,
                    ];
                } else {
                    $reqVal = $this->parseCapacityGb($cond->expected_value);
                    if ($reqVal === null) {
                        continue;
                    }
                    $requirements[] = [
                        'key' => $cond->fact_key,
                        'label' => $cond->fact_key === 'ram_gb' ? 'RAM' : 'Penyimpanan',
                        'operator' => $cond->operator,
                        'required' => $reqVal,
                        'required_label' => $this->formatCapacity($reqVal),
                        'source' => 'rule:'.$rule->name,
                        'source_label' => 'aturan '.$rule->name,
                        'rule_operator' => $cond->operator,
                        'rule_expected' => (string) $cond->expected_value,
                    ];
                }
            }
        }

        if (!$hasVerifiable) {
            return [
                'requirements' => [],
                'limitations' => ["Kebutuhan {$usage}: aturan yang tersedia tidak menentukan syarat processor/RAM/penyimpanan laptop, hanya persyaratan pilihan Anda yang dipakai."],
            ];
        }

        return ['requirements' => $requirements, 'limitations' => []];
    }

    /**
     * Evaluasi boolean satu kandidat terhadap semua persyaratan.
     *
     * @param \App\Models\LaptopSpec $spec
     * @param array $built hasil buildRequirements()
     * @param array $inputFacts
     * @param array $firedRules nama rule yang terpicu (dihitung sekali di caller)
     * @return array{status: string, met: array, unmet: array, details: array}
     */
    public function evaluateCandidate($spec, array $built, array $inputFacts, array $firedRules = []): array
    {
        $requirements = $built['requirements'] ?? [];
        $limitations = $built['limitations'] ?? [];

        $met = [];
        $unmet = [];
        $checked = [];

        foreach ($requirements as $req) {
            $result = $this->checkRequirement($spec, $req);
            $checked[] = [
                'key' => $req['key'],
                'label' => $req['label'],
                'required' => $req['required_label'] ?? (string) $req['required'],
                'actual' => $result['actual_label'],
                'passed' => $result['passed'],
                'source' => $req['source'],
                'source_label' => $req['source_label'],
                'reason' => $result['reason'],
            ];
            if ($result['passed']) {
                $met[] = $result['reason'];
            } else {
                $unmet[] = $result['reason'];
            }
        }

        // Aturan yang terpicu untuk fakta ini (dihitung sekali di caller).
        $fired = $firedRules;

        $status = empty($unmet) ? 'sesuai' : 'alternatif';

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
     * @return array{passed: bool, reason: string, actual_label: string}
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
                    'actual_label' => (string) $actual,
                    'reason' => "Processor {$actual}: kebutuhan tidak dapat diklasifikasikan ({$reqLabel}), tidak dijadikan syarat gagal ({$sourceLabel})",
                ];
            }
            if ($actualTier === null) {
                return [
                    'passed' => false,
                    'actual_label' => (string) $actual,
                    'reason' => "Processor {$actual}: tidak dapat diklasifikasikan, belum memenuhi minimum {$reqLabel} ({$sourceLabel})",
                ];
            }
            if ($actualTier >= $reqTier) {
                return [
                    'passed' => true,
                    'actual_label' => (string) $actual,
                    'reason' => "Processor terpenuhi ({$actual}, minimum {$reqLabel} — {$sourceLabel})",
                ];
            }

            return [
                'passed' => false,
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
                    'actual_label' => $actualLabel,
                    'reason' => "{$label} terpenuhi ({$actualLabel}, minimum {$reqLabel} — {$sourceLabel})",
                ];
            }

            return [
                'passed' => false,
                'actual_label' => $actualLabel,
                'reason' => "{$label} {$actualLabel} di bawah minimum {$reqLabel} ({$sourceLabel})",
            ];
        }

        return [
            'passed' => false,
            'actual_label' => '-',
            'reason' => "Syarat {$key} tidak dikenal",
        ];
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
                if (!array_key_exists($cond->fact_key, $inputFacts)) {
                    $ok = false;
                    break;
                }
                if (!$this->matchCondition($inputFacts[$cond->fact_key], $cond->operator, $cond->expected_value)) {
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

    /**
     * Klasifikasi tingkat keluarga processor untuk prototipe.
     * Tingkat 1: i3 / Ryzen 3. Tingkat 2: i5 / Ryzen 5. Tingkat 3: i7 / Ryzen 7.
     * Tidak dikenal / kosong => null (bukan asumsi tingkat tertentu).
     */
    public function classifyProcessorTier($processor): ?int
    {
        if (!is_string($processor) || trim($processor) === '') {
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
        if (!is_string($value)) {
            return null;
        }

        $v = mb_strtolower(trim($value));
        if ($v === '') {
            return null;
        }

        if (!preg_match('/^([\d.,\s]+)\s*(tb|gb|mb)?$/', $v, $m)) {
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
    private function parseBudgetConstraint(string $budgetRange): ?array
    {
        $raw = trim($budgetRange);

        // Rentang "min - max".
        if (preg_match('/^([\d.,]+)\s*-\s*([\d.,]+)$/', $raw, $m)) {
            return [
                'min' => (float) str_replace([',', '.'], '', $m[1]),
                'max' => (float) str_replace([',', '.'], '', $m[2]),
            ];
        }

        // Operator perbandingan di depan angka: <, <=, >, >=.
        if (preg_match('/^(<=|>=|<|>)\s*([\d.,]+)$/', $raw, $m)) {
            return [
                'operator' => $m[1],
                'value' => (float) str_replace([',', '.'], '', $m[2]),
            ];
        }

        // Angka polos: perlakukan sebagai batas atas (<= nilai).
        if (preg_match('/^([\d.,]+)$/', $raw, $m)) {
            return [
                'operator' => '<=',
                'value' => (float) str_replace([',', '.'], '', $m[1]),
            ];
        }

        return null;
    }

    /**
     * Check if laptop price matches budget range (hard constraint).
     *
     * @param mixed $price
     * @param string $budgetRange
     * @return bool
     */
    private function matchBudgetRange($price, string $budgetRange): bool
    {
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
     * @param DiagnosticSession $session
     * @param array $candidates ['spec_id' => ['status'=>string,'matches'=>[],'unmet'=>[],'details'=>[]]]
     * @return void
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
            if (!empty($met)) {
                $parts[] = 'Terpenuhi: '.implode('; ', $met);
            }
            if (!empty($unmet)) {
                $parts[] = 'Belum terpenuhi: '.implode('; ', $unmet);
            }
            $matchReason = !empty($parts)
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
