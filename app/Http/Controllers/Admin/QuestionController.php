<?php

namespace App\Http\Controllers\Admin;

use App\Models\DiagnosticQuestion;
use App\Models\DiagnosticQuestionOption;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use App\Services\ConsultationSchemaService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuestionController
{
    private ConsultationSchemaService $schemaService;

    public function __construct(ConsultationSchemaService $schemaService)
    {
        $this->schemaService = $schemaService;
    }

    /**
     * Daftar pertanyaan dengan pilihan aktif.
     */
    public function index()
    {
        $questions = DiagnosticQuestion::with('activeOptions')
            ->orderBy('step')
            ->orderBy('sort_order')
            ->paginate(10);

        return Inertia::render('Admin/Question/Index', [
            'questions' => $questions,
        ]);
    }

    /**
     * Detail pertanyaan dan pilihan, plus info rule yang terkait.
     */
    public function show(DiagnosticQuestion $question)
    {
        $question->load('options');

        // Hitung rule yang menggunakan nilai-nilai pilihan ini
        $rulesCoverage = [];
        foreach ($question->options as $option) {
            $affectedRules = $this->findRulesUsingValue($question->field_key, $option->value);
            $rulesCoverage[$option->id] = [
                'count' => count($affectedRules),
                'affects_spec' => $this->hasSpecConclusion($affectedRules),
            ];
        }

        return Inertia::render('Admin/Question/Show', [
            'question' => $question,
            'rulesCoverage' => $rulesCoverage,
            'registryConfig' => config('consultation.fields.'.$question->field_key),
        ]);
    }

    /**
     * Form edit label, deskripsi, urutan pertanyaan.
     * field_key, input_type, step TIDAK bisa diubah (immutable).
     */
    public function edit(DiagnosticQuestion $question)
    {
        return Inertia::render('Admin/Question/Edit', [
            'question' => $question,
            'registryConfig' => config('consultation.fields.'.$question->field_key),
        ]);
    }

    /**
     * Update label, deskripsi, urutan, status aktif.
     */
    public function update(Request $request, DiagnosticQuestion $question)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
            'is_required' => 'required|boolean',
        ]);

        $question->update($validated);
        $this->schemaService->invalidateCache();

        return redirect()
            ->route('admin.questions.show', $question)
            ->with('success', 'Pertanyaan berhasil diperbarui.');
    }

    /**
     * Form edit pilihan: tambah, ubah label/hint/urutan, nonaktifkan.
     */
    public function editOption(DiagnosticQuestion $question, DiagnosticQuestionOption $option)
    {
        abort_if($option->diagnostic_question_id !== $question->id, 404);

        return Inertia::render('Admin/Question/EditOption', [
            'question' => $question,
            'option' => $option,
        ]);
    }

    /**
     * Update pilihan: label, hint, urutan, status.
     * value TIDAK boleh diubah jika ada rule yang menggunakannya.
     */
    public function updateOption(Request $request, DiagnosticQuestion $question, DiagnosticQuestionOption $option)
    {
        abort_if($option->diagnostic_question_id !== $question->id, 404);

        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'hint' => 'nullable|string|max:255',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
        ]);

        $option->update($validated);
        $this->schemaService->invalidateCache();

        return redirect()
            ->route('admin.questions.show', $question)
            ->with('success', 'Pilihan berhasil diperbarui.');
    }

    /**
     * Tambah pilihan baru untuk pertanyaan.
     */
    public function storeOption(Request $request, DiagnosticQuestion $question)
    {
        $validated = $request->validate([
            'value' => 'required|string|max:100|unique:diagnostic_question_options,value,NULL,id,diagnostic_question_id,'.$question->id,
            'label' => 'required|string|max:255',
            'hint' => 'nullable|string|max:255',
            'sort_order' => 'required|integer|min:0',
        ]);

        DiagnosticQuestionOption::create([
            'diagnostic_question_id' => $question->id,
            ...$validated,
            'is_active' => true,
        ]);

        $this->schemaService->invalidateCache();

        return redirect()
            ->route('admin.questions.show', $question)
            ->with('success', 'Pilihan berhasil ditambahkan.');
    }

    /**
     * Nonaktifkan pilihan (tidak ada hard delete).
     * Jika pilihan masih dipakai rule aktif, reject dengan peringatan.
     */
    public function deactivateOption(DiagnosticQuestion $question, DiagnosticQuestionOption $option)
    {
        abort_if($option->diagnostic_question_id !== $question->id, 404);

        $affectedRules = $this->findRulesUsingValue($question->field_key, $option->value);
        if (! empty($affectedRules)) {
            return back()->with('error',
                'Tidak bisa menonaktifkan pilihan ini karena masih digunakan oleh rule aktif.'
            );
        }

        $option->update(['is_active' => false]);
        $this->schemaService->invalidateCache();

        return back()->with('success', 'Pilihan berhasil dinonaktifkan.');
    }

    /**
     * Temukan rule yang menggunakan kombinasi field_key dan value tertentu.
     */
    private function findRulesUsingValue(string $fieldKey, string $value): array
    {
        // Query rule_conditions dengan field_key dan expected_value (simple search).
        // Untuk production, perlu parsing lebih kompleks untuk array values.
        // Untuk sekarang, asumsi nilai scalar atau array dengan in/not_in operator.
        $conditions = RuleCondition::where('fact_key', $fieldKey)
            ->get();

        $ruleIds = [];
        foreach ($conditions as $condition) {
            $expectedValue = $condition->expected_value;

            // Jika operator dalam, check apakah value ada dalam array
            if (in_array($condition->operator, ['in', 'not_in']) && is_array($expectedValue)) {
                if (in_array($value, $expectedValue, true)) {
                    $ruleIds[] = $condition->rule_id;
                }
            } elseif ($expectedValue === $value) {
                // Operator equals atau lainnya
                $ruleIds[] = $condition->rule_id;
            }
        }

        return array_unique($ruleIds);
    }

    /**
     * Cek apakah rule memiliki kesimpulan rec_* (memengaruhi spesifikasi).
     */
    private function hasSpecConclusion(array $ruleIds): bool
    {
        return RuleConclusion::whereIn('rule_id', $ruleIds)
            ->where('conclusion_code', 'like', 'rec_%')
            ->exists();
    }
}
