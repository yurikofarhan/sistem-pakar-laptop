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

    /**
     * Evaluate a single rule against current facts.
     * All conditions use AND logic.
     *
     * @param  array  $facts  ['key' => 'value']
     */
    public function evaluateRule(Rule $rule, array $facts): bool
    {
        $conditions = $rule->conditions()->get();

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
            'equals' => $actualValue == $expectedValue,
            'not_equals' => $actualValue != $expectedValue,
            'greater_than' => $actualValue > $expectedValue,
            'greater_than_or_equal' => $actualValue >= $expectedValue,
            'less_than' => $actualValue < $expectedValue,
            'less_than_or_equal' => $actualValue <= $expectedValue,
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
     * Infer conclusions from rules using forward chaining.
     * Process rules in priority DESC order.
     * Stop if max iterations reached or no new facts inferred.
     *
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

                    // Apply conclusions to facts.
                    // Kebijakan penggabungan eksplisit: kesimpulan spesifikasi
                    // (rec_*) digabung secara semantik (batas minimum → nilai
                    // maksimum), BUKAN oleh urutan iterasi/eksekusi aturan.
                    $conclusions = $rule->conclusions()->get();
                    foreach ($conclusions as $conclusion) {
                        $key = $conclusion->conclusion_code;
                        $value = $conclusion->conclusion_value;

                        if (! $this->mergeConclusion($facts, $key, $value)) {
                            // Nilai existing lebih kuat/lebih spesifik:
                            // kesimpulan baru tidak ditulis (deterministik).
                            continue;
                        }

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
            if (! $ruleApplied) {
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
        $specs = LaptopSpec::where('is_active', true)
            ->where('verification_status', 'verified')
            ->get();

        $budgetRange = $inputFacts['budget_range'] ?? null;

        // Kesimpulan spesifikasi hasil inferensi (rec_*) sebagai sumber
        // persyaratan utama bila tersedia. Sesi tanpa rec_* memakai
        // perilaku historis (input + basis pengetahuan lama).
        $finalFacts = $session->inference_result['final_facts'] ?? [];

        $requirements = $this->buildRequirements($inputFacts, $finalFacts);

        // Preferensi merek (soft): tidak menyaring kandidat, tetapi
        // dijadikan tie-breaker setelah harga agar preferensi tetap dihargai
        // tanpa mengubah hard constraint anggaran/spesifikasi.
        $preferredBrand = isset($finalFacts['brand_preference']) && $finalFacts['brand_preference'] !== ''
            ? mb_strtolower((string) $finalFacts['brand_preference'])
            : null;

        // Aturan yang terpicu oleh fakta input dihitung sekali untuk semua
        // kandidat (sumber alasan, bukan skor).
        $firedRules = $this->firedRuleNames($inputFacts);

        $full = [];
        $alternatives = [];

        foreach ($specs as $spec) {
            // Gerbang wajib: di luar anggaran -> buang.
            if ($budgetRange !== null && ! $this->matchBudgetRange($spec->price, $budgetRange)) {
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

        foreach ($ordered as $id => $row) {
            unset($ordered[$id]['_sort_price'], $ordered[$id]['_sort_brand'], $ordered[$id]['_sort_model'], $ordered[$id]['_sort_preferred']);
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
    public function buildRequirements(array $inputFacts, array $finalFacts = []): array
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

        // Persyaratan dari hasil inferensi spesifikasi (rec_*) — sumber utama.
        // Bila ada, kesimpulan mengesampingkan persyaratan input/rule untuk
        // atribut yang sama agar nilai lama tidak menggantikan inferensi.
        $inferenceReqs = $this->buildInferenceRequirements($finalFacts);
        if (! empty($inferenceReqs['requirements'])) {
            $overrideKeys = array_map(
                fn ($req) => $req['key'],
                $inferenceReqs['requirements']
            );
            $requirements = array_values(array_filter(
                $requirements,
                fn ($req) => ! in_array($req['key'], $overrideKeys, true)
            ));
            $requirements = array_merge($requirements, $inferenceReqs['requirements']);
            foreach ($inferenceReqs['limitations'] as $lim) {
                $limitations[] = $lim;
            }
        }

        return [
            'requirements' => $requirements,
            'limitations' => $limitations,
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
    public function buildInferenceRequirements(array $finalFacts): array
    {
        if (empty($finalFacts)) {
            return ['requirements' => [], 'limitations' => []];
        }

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
                if (! in_array($cond->fact_key, ['ram_gb', 'storage_gb', 'processor'], true)) {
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

        if (! $hasVerifiable) {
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
     * @param  LaptopSpec  $spec
     * @param  array  $built  hasil buildRequirements()
     * @param  array  $firedRules  nama rule yang terpicu (dihitung sekali di caller)
     * @return array{status: string, met: array, unmet: array, details: array}
     */
    public function evaluateCandidate($spec, array $built, array $inputFacts, array $firedRules = []): array
    {
        $requirements = $built['requirements'] ?? [];
        $limitations = $built['limitations'] ?? [];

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
        if (empty($requirements) || $evaluatedCount === 0) {
            $limitations[] = 'Tidak ada persyaratan yang dapat dievaluasi — status kandidat tidak dapat dipastikan dari data yang tersedia.';
            $status = 'alternatif';
        } elseif (! empty($unmet)) {
            $status = 'alternatif';
        } else {
            $status = 'sesuai';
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
     * @param  mixed  $price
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
