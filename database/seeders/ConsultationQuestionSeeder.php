<?php

namespace Database\Seeders;

use App\Models\DiagnosticQuestion;
use App\Models\DiagnosticQuestionOption;
use App\Services\ConsultationSchemaService;
use Illuminate\Database\Seeder;

class ConsultationQuestionSeeder extends Seeder
{
    /**
     * Label & hint ramah pengguna untuk setiap nilai opsi.
     * Nilai (value) tetap mengikuti registry config/consultation.php agar
     * kompatibel dengan kondisi rule; hanya tampilan yang diperkaya.
     */
    private const OPTION_COPY = [
        'usage' => [
            'kuliah' => ['Kuliah & Tugas', 'Word, Excel, browsing, dan tugas kampus'],
            'programming' => ['Programming', 'Coding, kompilasi, container, dan development'],
            'gaming' => ['Gaming', 'Game modern dengan kebutuhan grafis tinggi'],
            'content-creation' => ['Content Creation', 'Editing video/foto, desain, dan 3D'],
        ],
        'application' => [
            'vscode' => ['VS Code', 'Editor kode dan development ringan'],
            'android-studio' => ['Android Studio', 'Membuat aplikasi Android + emulator'],
            'docker' => ['Docker', 'Container, server lokal, dan database'],
            'figma' => ['Figma', 'Desain UI/UX dan prototyping'],
            'sketchup' => ['SketchUp', 'Pemodelan 3D arsitektur'],
            'ms-office' => ['Microsoft Office', 'Word, Excel, dan PowerPoint'],
            'browser' => ['Browser', 'Banyak tab dan aplikasi web'],
            'blender' => ['Blender', '3D modeling dan rendering'],
            'photoshop' => ['Adobe Photoshop', 'Edit foto dan grafis'],
        ],
        'secondary_needs' => [
            'vm-emulator' => ['Virtual Machine / Emulator', 'VM, emulator Android, atau sandbox'],
            'video-editing' => ['Video Editing', 'Premiere, DaVinci, atau sejenisnya'],
            'cad-3d' => ['CAD / 3D', 'AutoCAD dan pemodelan engineering'],
            'gaming' => ['Gaming', 'Sesi gaming tambahan di luar kebutuhan utama'],
            'data-science' => ['Data Science', 'Python, machine learning, dataset besar'],
        ],
        'usage_intensity' => [
            'ringan' => ['Ringan', 'Penggunaan kasual, kurang dari 4 jam/hari'],
            'sedang' => ['Sedang', 'Sekitar 4–8 jam/hari'],
            'berat' => ['Berat', 'Lebih dari 8 jam/hari atau beban kerja tinggi'],
        ],
        'graphics_need' => [
            'rendah' => ['Rendah', 'Cukup grafis terintegrasi'],
            'sedang' => ['Sedang', 'Edit foto dan desain ringan'],
            'tinggi' => ['Tinggi', 'Rendering, 3D, atau gaming berat'],
        ],
        'multitasking' => [
            'rendah' => ['Rendah', 'Satu sampai dua aplikasi sekaligus'],
            'sedang' => ['Sedang', 'Beberapa aplikasi bersamaan'],
            'tinggi' => ['Tinggi', 'Banyak tab dan aplikasi berat bersamaan'],
        ],
        'budget_range' => [
            '< 10000000' => ['Di bawah Rp10 juta', 'Pilihan entry level'],
            '10000000 - 15000000' => ['Rp10 juta – Rp15 juta', 'Kelas menengah'],
            '> 15000000' => ['Di atas Rp15 juta', 'Kelas premium'],
        ],
        'brand' => [
            'ASUS' => ['ASUS', 'Preferensi merek ASUS'],
            'Lenovo' => ['Lenovo', 'Preferensi merek Lenovo'],
            'Acer' => ['Acer', 'Preferensi merek Acer'],
            'any' => ['Tidak ada preferensi', 'Semua merek dipertimbangkan'],
        ],
        'portability' => [
            'low' => ['Rendah', 'Jarang dibawa, berat bukan masalah'],
            'medium' => ['Sedang', 'Seimbang antara performa dan mobilitas'],
            'high' => ['Tinggi', 'Sering dibawa, butuh laptop ringan'],
        ],
    ];

    public function run(): void
    {
        $config = config('consultation');
        $fields = $config['fields'] ?? [];
        $allowedValues = $config['allowed_values'] ?? [];

        foreach ($fields as $fieldKey => $fieldConfig) {
            $question = DiagnosticQuestion::updateOrCreate(
                ['field_key' => $fieldKey],
                [
                    'label' => $fieldConfig['label'],
                    'description' => $fieldConfig['description'],
                    'input_type' => $fieldConfig['type'],
                    'step' => $fieldConfig['step'],
                    'sort_order' => 0,
                    'is_required' => $fieldConfig['required'],
                    'is_active' => true,
                ]
            );

            $values = $allowedValues[$fieldKey] ?? [];
            foreach ($values as $index => $value) {
                [$label, $hint] = self::OPTION_COPY[$fieldKey][$value]
                    ?? [ucfirst(str_replace(['-', '_'], ' ', $value)), null];

                DiagnosticQuestionOption::updateOrCreate(
                    [
                        'diagnostic_question_id' => $question->id,
                        'value' => $value,
                    ],
                    [
                        'label' => $label,
                        'hint' => $hint,
                        'sort_order' => $index,
                        'is_active' => true,
                    ]
                );
            }
        }

        app(ConsultationSchemaService::class)->invalidateCache();
    }
}
