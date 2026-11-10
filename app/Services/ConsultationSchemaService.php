<?php

namespace App\Services;

use App\Models\DiagnosticQuestion;
use Illuminate\Support\Facades\Cache;

class ConsultationSchemaService
{
    /**
     * Dapatkan schema pertanyaan dari database, dengan fallback ke registry.
     * Cache result selama 1 jam agar tidak query DB setiap kali.
     */
    public function formSchema(): array
    {
        return Cache::remember('consultation_schema', 3600, function () {
            $questions = DiagnosticQuestion::where('is_active', true)
                ->orderBy('step')
                ->orderBy('sort_order')
                ->with('activeOptions')
                ->get();

            if ($questions->isEmpty()) {
                return $this->registrySchema();
            }

            return $questions->map(function (DiagnosticQuestion $question) {
                return [
                    'field_key' => $question->field_key,
                    'label' => $question->label,
                    'description' => $question->description,
                    'type' => $question->input_type,
                    'step' => $question->step,
                    'required' => $question->is_required,
                    'options' => $question->activeOptions->map(fn ($opt) => [
                        'value' => $opt->value,
                        'label' => $opt->label,
                        'hint' => $opt->hint,
                    ])->toArray(),
                ];
            })->toArray();
        });
    }

    /**
     * Schema fallback dari registry jika tabel kosong.
     * Digunakan agar tes lama tetap lulus tanpa seeding.
     */
    private function registrySchema(): array
    {
        $config = config('consultation');
        $fields = $config['fields'] ?? [];
        $allowedValues = $config['allowed_values'] ?? [];

        return array_map(function ($fieldKey, $fieldConfig) use ($allowedValues) {
            $values = $allowedValues[$fieldKey] ?? [];

            return [
                'field_key' => $fieldKey,
                'label' => $fieldConfig['label'],
                'description' => $fieldConfig['description'],
                'type' => $fieldConfig['type'],
                'step' => $fieldConfig['step'],
                'required' => $fieldConfig['required'],
                'options' => array_map(fn ($value) => [
                    'value' => $value,
                    'label' => ucfirst(str_replace('-', ' ', $value)),
                    'hint' => null,
                ], $values),
            ];
        }, array_keys($fields), $fields);
    }

    /**
     * Validasi input_facts terhadap schema.
     * Return array pesan error jika tidak valid, kosong jika valid.
     */
    public function validateInputFacts(array $facts): array
    {
        $schema = $this->formSchema();
        $fieldsByKey = [];
        foreach ($schema as $field) {
            $fieldsByKey[$field['field_key']] = $field;
        }

        $errors = [];

        foreach ($fieldsByKey as $fieldKey => $fieldConfig) {
            $value = $facts[$fieldKey] ?? null;

            // Nilai dianggap kosong: null, string kosong, atau array kosong.
            // Penting untuk multi-select wajib: `[]` tidak boleh lolos.
            $isEmpty = $value === null
                || $value === ''
                || (is_array($value) && $value === []);

            // Jika wajib
            if ($fieldConfig['required'] && $isEmpty) {
                $errors[$fieldKey] = "{$fieldConfig['label']} wajib diisi.";

                continue;
            }

            // Jika tidak ada nilai, skip validasi lebih lanjut (tidak wajib)
            if ($isEmpty) {
                continue;
            }

            // Validasi tipe dan nilai
            if ($fieldConfig['type'] === 'multi' && is_array($value)) {
                $validValues = array_map(fn ($opt) => $opt['value'], $fieldConfig['options']);
                foreach ($value as $v) {
                    if (! in_array($v, $validValues, true)) {
                        $errors[$fieldKey] = "Nilai '{$v}' tidak valid untuk {$fieldConfig['label']}.";
                    }
                }
            } elseif ($fieldConfig['type'] === 'single') {
                $validValues = array_map(fn ($opt) => $opt['value'], $fieldConfig['options']);
                if (! in_array($value, $validValues, true)) {
                    $errors[$fieldKey] = "Nilai '{$value}' tidak valid untuk {$fieldConfig['label']}.";
                }
            }
        }

        return $errors;
    }

    /**
     * Dapatkan nilai-nilai valid untuk field_key tertentu.
     */
    public function allowedValues(string $fieldKey): array
    {
        $schema = $this->formSchema();
        foreach ($schema as $field) {
            if ($field['field_key'] === $fieldKey) {
                return array_map(fn ($opt) => $opt['value'], $field['options']);
            }
        }

        return [];
    }

    /**
     * Invalidate cache ketika ada perubahan pertanyaan atau pilihan.
     */
    public function invalidateCache(): void
    {
        Cache::forget('consultation_schema');
    }
}
