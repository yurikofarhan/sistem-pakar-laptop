<?php

use App\Models\Rule;
use Illuminate\Database\Migrations\Migration;

/**
 * Basis pengetahuan tambahan untuk kebutuhan KULIAH yang sebelumnya
 * tidak terakomodasi (tidak menghasilkan kesimpulan rec_*).
 *
 * Lima aturan, semua memakai operator yang benar-benar didukung
 * matchCondition():
 *   - equals  : usage, graphics_need
 *   - in      : secondary_needs, application (array, semantik OR)
 *
 * Catatan desain:
 *   - `usage_intensity` TIDAK dipakai sebagai bobot gaming (itu intensitas
 *     penggunaan umum, bukan intensitas game).
 *   - Gaming sekunder TIDAK menghasilkan processor kelas-tinggi; kelas-tinggi
 *     tetap khusus usage=gaming (rule "Gaming Berat").
 *   - Rule A dan B boleh aktif bersamaan; penggabungan kesimpulan rec_*
 *     deterministik lewat mergeConclusion() (RAM=max, processor=tier
 *     tertinggi, GPU=dedicated menang).
 *
 * Idempotent: Rule::firstOrCreate berdasarkan nama; kondisi/kesimpulan
 * firstOrCreate. Dijalankan ulang tidak membuat duplikat.
 * Rollback: hapus lima rule ini berdasarkan nama (kondisi & kesimpulan
 * ikut terhapus via foreign key cascadeOnDelete).
 */
return new class extends Migration
{
    /**
     * Definisi aturan baru. Urutan prioritas: A1 > A2 > A3 > B1 > B2.
     *
     * @return array<int, array<string, mixed>>
     */
    private function rules(): array
    {
        return [
            [
                'name' => 'Kuliah Gaming Grafis Tinggi',
                'priority' => 114,
                'description' => 'Kuliah dengan kebutuhan gaming sekunder dan grafis tinggi → processor kelas menengah, RAM 16GB, GPU dedicated',
                'conditions' => [
                    ['usage', 'equals', 'kuliah'],
                    ['secondary_needs', 'in', ['gaming']],
                    ['graphics_need', 'equals', 'tinggi'],
                ],
                'conclusions' => [
                    ['rec_processor', 'kelas-menengah'],
                    ['rec_ram_gb', '16'],
                    ['rec_gpu', 'dedicated'],
                ],
            ],
            [
                'name' => 'Kuliah Gaming Grafis Sedang',
                'priority' => 112,
                'description' => 'Kuliah dengan kebutuhan gaming sekunder dan grafis sedang → processor kelas menengah, RAM 16GB, GPU integrated',
                'conditions' => [
                    ['usage', 'equals', 'kuliah'],
                    ['secondary_needs', 'in', ['gaming']],
                    ['graphics_need', 'equals', 'sedang'],
                ],
                'conclusions' => [
                    ['rec_processor', 'kelas-menengah'],
                    ['rec_ram_gb', '16'],
                    ['rec_gpu', 'integrated'],
                ],
            ],
            [
                'name' => 'Kuliah Gaming Grafis Rendah',
                'priority' => 108,
                'description' => 'Kuliah dengan kebutuhan gaming sekunder dan grafis rendah → processor kelas dasar, RAM 8GB, GPU integrated',
                'conditions' => [
                    ['usage', 'equals', 'kuliah'],
                    ['secondary_needs', 'in', ['gaming']],
                    ['graphics_need', 'equals', 'rendah'],
                ],
                'conclusions' => [
                    ['rec_processor', 'kelas-dasar'],
                    ['rec_ram_gb', '8'],
                    ['rec_gpu', 'integrated'],
                ],
            ],
            [
                'name' => 'Kuliah Aplikasi Berat',
                'priority' => 107,
                'description' => 'Kuliah memakai aplikasi berat (Android Studio/Docker/Blender/Photoshop/SketchUp) → processor kelas menengah, RAM 16GB, GPU integrated',
                'conditions' => [
                    ['usage', 'equals', 'kuliah'],
                    ['application', 'in', ['android-studio', 'docker', 'blender', 'photoshop', 'sketchup']],
                ],
                'conclusions' => [
                    ['rec_processor', 'kelas-menengah'],
                    ['rec_ram_gb', '16'],
                    ['rec_gpu', 'integrated'],
                ],
            ],
            [
                'name' => 'Kuliah Aplikasi Ringan',
                'priority' => 103,
                'description' => 'Kuliah memakai aplikasi ringan (VS Code/Figma/MS Office/Browser) → processor kelas dasar, RAM 8GB, GPU integrated',
                'conditions' => [
                    ['usage', 'equals', 'kuliah'],
                    ['application', 'in', ['vscode', 'figma', 'ms-office', 'browser']],
                ],
                'conclusions' => [
                    ['rec_processor', 'kelas-dasar'],
                    ['rec_ram_gb', '8'],
                    ['rec_gpu', 'integrated'],
                ],
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->rules() as $data) {
            $rule = Rule::firstOrCreate(
                ['name' => $data['name']],
                [
                    'priority' => $data['priority'],
                    'is_active' => true,
                    'activation' => 'once',
                    'description' => $data['description'],
                ]
            );

            foreach ($data['conditions'] as [$factKey, $operator, $expected]) {
                $rule->conditions()->firstOrCreate(
                    ['fact_key' => $factKey, 'operator' => $operator],
                    ['expected_value' => $expected]
                );
            }

            foreach ($data['conclusions'] as [$code, $value]) {
                $rule->conclusions()->firstOrCreate(
                    ['conclusion_code' => $code],
                    ['conclusion_value' => $value]
                );
            }
        }
    }

    public function down(): void
    {
        $names = array_map(fn (array $r) => $r['name'], $this->rules());

        // Hapus hanya rule yang ditambahkan migration ini. Kondisi dan
        // kesimpulan ikut terhapus via cascadeOnDelete pada foreign key.
        Rule::whereIn('name', $names)->delete();
    }
};
