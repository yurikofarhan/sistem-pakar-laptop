<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SortsRequests;
use App\Http\Controllers\Controller;
use App\Models\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule as ValidationRule;
use Illuminate\Validation\ValidationException;

class RuleController extends Controller
{
    use SortsRequests;

    /** Kolom yang boleh diurutkan di halaman daftar (whitelist). */
    private const INDEX_SORTABLE = ['name', 'priority'];

    private const SUPPORTED_OPERATORS = [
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

    private const ARRAY_OPERATORS = ['in', 'contains_all', 'not_in'];

    private const NULL_OPERATORS = ['null', 'not_null'];

    /**
     * Display a listing of rules.
     */
    public function index(Request $request)
    {
        $query = Rule::withCount(['conditions', 'conclusions']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        [$sortColumn, $sortDirection] = $this->resolveSort($request, self::INDEX_SORTABLE, 'priority', 'desc');
        $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'asc'); // tiebreaker deterministik

        return inertia('Admin/Rule/Index', [
            'rules' => $query->paginate($this->resolvePerPage($request))->withQueryString(),
            'filters' => [
                'search' => $request->search,
                'is_active' => $request->input('is_active'),
            ],
            'sort' => ($sortDirection === 'desc' ? '-' : '').$sortColumn,
        ]);
    }

    /**
     * Show the form for creating a new rule.
     */
    public function create()
    {
        return inertia('Admin/Rule/Create', [
            'operators' => self::SUPPORTED_OPERATORS,
            'arrayOperators' => self::ARRAY_OPERATORS,
        ]);
    }

    /**
     * Store a newly created rule with conditions and conclusions.
     */
    public function store(Request $request)
    {
        $validated = $this->validateRule($request);

        try {
            $rule = DB::transaction(function () use ($validated): Rule {
                $rule = Rule::create([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'priority' => $validated['priority'],
                    'is_active' => $validated['is_active'] ?? true,
                    'activation' => $validated['activation'] ?? 'once',
                ]);

                $this->saveConditions($rule, $validated['conditions'] ?? []);
                $this->saveConclusions($rule, $validated['conclusions'] ?? []);

                return $rule;
            });

            return redirect()->route('admin.rules.show', $rule)
                ->with('success', 'Aturan berhasil disimpan.');
        } catch (\Throwable $e) {

            return back()->with('error', 'Gagal menyimpan aturan. Silakan coba lagi.')->withInput();
        }
    }

    /**
     * Display the specified rule.
     */
    public function show(string $id)
    {
        $rule = Rule::with(['conditions', 'conclusions'])->findOrFail($id);

        return inertia('Admin/Rule/Show', [
            'rule' => $rule,
            'operators' => self::SUPPORTED_OPERATORS,
        ]);
    }

    /**
     * Show the form for editing the specified rule.
     */
    public function edit(string $id)
    {
        $rule = Rule::with(['conditions', 'conclusions'])->findOrFail($id);

        return inertia('Admin/Rule/Edit', [
            'rule' => $rule,
            'operators' => self::SUPPORTED_OPERATORS,
            'arrayOperators' => self::ARRAY_OPERATORS,
        ]);
    }

    /**
     * Update the specified rule with conditions and conclusions.
     */
    public function update(Request $request, string $id)
    {
        $rule = Rule::findOrFail($id);
        $validated = $this->validateRule($request);

        try {
            DB::transaction(function () use ($rule, $validated): void {
                $rule->update([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'priority' => $validated['priority'],
                    'is_active' => $validated['is_active'] ?? true,
                    'activation' => $validated['activation'] ?? 'once',
                ]);

                // Replace conditions and conclusions
                $rule->conditions()->delete();
                $rule->conclusions()->delete();

                $this->saveConditions($rule, $validated['conditions'] ?? []);
                $this->saveConclusions($rule, $validated['conclusions'] ?? []);
            });

            return redirect()->route('admin.rules.show', $rule)
                ->with('success', 'Aturan berhasil diperbarui.');
        } catch (\Throwable $e) {

            return back()->with('error', 'Gagal memperbarui aturan. Silakan coba lagi.')->withInput();
        }
    }

    /**
     * Remove the specified rule (does not affect history).
     */
    public function destroy(string $id)
    {
        $rule = Rule::findOrFail($id);

        try {
            DB::transaction(function () use ($rule): void {
                // Delete conditions and conclusions first
                $rule->conditions()->delete();
                $rule->conclusions()->delete();

                // Delete rule (history referencing old inference results remains)
                $rule->delete();
            });

            return redirect()->route('admin.rules.index')
                ->with('success', 'Aturan berhasil dihapus. Riwayat diagnosis lama tetap tersimpan.');
        } catch (\Throwable $e) {

            return back()->with('error', 'Gagal menghapus aturan. Silakan coba lagi.');
        }
    }

    /**
     * Validate rule payload including conditions and conclusions.
     */
    private function validateRule(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'priority' => 'required|integer|min:0|max:9999',
            'is_active' => 'boolean',
            'activation' => 'required|in:once,reusable',
            'conditions' => 'required|array|min:1',
            'conclusions' => 'required|array|min:1',
        ]);

        // Validate each condition
        $rules = [];
        foreach ($request->input('conditions', []) as $index => $condition) {
            $rules["conditions.{$index}.fact_key"] = [
                'required',
                'string',
                'max:255',
                ValidationRule::in(array_merge(
                    array_keys(config('consultation.fields', [])),
                    ['processor', 'ram_gb', 'storage_gb', 'rec_processor', 'rec_ram_gb', 'rec_storage_gb', 'rec_gpu', 'rec_weight_kg', 'rec_battery_wh', 'laptop_category'],
                )),
            ];
            $rules["conditions.{$index}.operator"] = 'required|in:'.implode(',', self::SUPPORTED_OPERATORS);
            $rules["conditions.{$index}.expected_value"] = 'required';
        }

        foreach ($request->input('conclusions', []) as $index => $conclusion) {
            $rules["conclusions.{$index}.conclusion_code"] = [
                'required',
                'string',
                'max:255',
                ValidationRule::in([
                    'rec_processor', 'rec_ram_gb', 'rec_storage_gb', 'rec_gpu', 'rec_weight_kg',
                    'rec_battery_wh', 'laptop_category', 'brand_preference', 'weight_preference',
                    'use_case', 'usage_target', 'ram_minimum', 'storage_minimum', 'battery_minimum',
                    'graphics_required',
                ]),
            ];
            $rules["conclusions.{$index}.conclusion_value"] = 'required';
        }

        $request->validate($rules);

        // Additional validation: operator vs expected_value type
        foreach ($request->input('conditions', []) as $index => $condition) {
            $operator = $condition['operator'];
            $value = $condition['expected_value'];
            $factKey = $condition['fact_key'];

            if (in_array($operator, self::ARRAY_OPERATORS)) {
                if (! is_array($value) || count($value) === 0) {
                    throw ValidationException::withMessages([
                        "conditions.{$index}.expected_value" => "Operator {$operator} membutuhkan array nilai.",
                    ]);
                }
            }

            if (in_array($operator, self::NULL_OPERATORS)) {
                continue;
            }

            $isNumericField = in_array($factKey, ['ram_gb', 'storage_gb', 'rec_ram_gb', 'rec_storage_gb', 'rec_weight_kg', 'rec_battery_wh'], true);
            $isNumericOperator = in_array($operator, ['greater_than', 'greater_than_or_equal', 'less_than', 'less_than_or_equal'], true);
            if ($isNumericOperator && (! $isNumericField || ! is_numeric($value))) {
                throw ValidationException::withMessages([
                    "conditions.{$index}.expected_value" => 'Operator numerik membutuhkan fakta dan nilai numerik yang didukung.',
                ]);
            }

            if ($isNumericField && ! is_numeric($value)) {
                throw ValidationException::withMessages([
                    "conditions.{$index}.expected_value" => 'Fakta ini membutuhkan nilai numerik.',
                ]);
            }

            if ($factKey === 'application' && $operator === 'contains_all') {
                $allowed = config('consultation.allowed_values.application', []);
                if (array_diff($value, $allowed) !== []) {
                    throw ValidationException::withMessages([
                        "conditions.{$index}.expected_value" => 'Nilai aplikasi tidak dikenal.',
                    ]);
                }
            }

            if (is_array($value)) {
                throw ValidationException::withMessages([
                    "conditions.{$index}.expected_value" => "Operator {$operator} membutuhkan nilai scalar.",
                ]);
            }
        }

        return $validated;
    }

    /**
     * Save conditions for a rule.
     */
    private function saveConditions(Rule $rule, array $conditions): void
    {
        foreach ($conditions as $condition) {
            $value = $condition['expected_value'];

            // For in/not_in, expected_value is array — already handled by json cast
            $rule->conditions()->create([
                'fact_key' => $condition['fact_key'],
                'operator' => $condition['operator'],
                'expected_value' => $value,
            ]);
        }
    }

    /**
     * Save conclusions for a rule.
     */
    private function saveConclusions(Rule $rule, array $conclusions): void
    {
        foreach ($conclusions as $conclusion) {
            $rule->conclusions()->create([
                'conclusion_code' => $conclusion['conclusion_code'],
                'conclusion_value' => $conclusion['conclusion_value'],
            ]);
        }
    }
}
