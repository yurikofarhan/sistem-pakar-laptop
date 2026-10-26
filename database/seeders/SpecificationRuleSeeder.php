<?php

namespace Database\Seeders;

use App\Models\Rule;
use Illuminate\Database\Seeder;

/**
 * Basis pengetahuan: aturan Forward Chaining yang menyimpulkan
 * spesifikasi laptop (processor kelas, RAM minimum, Storage, GPU)
 * dari fakta kebutuhan mahasiswa.
 *
 * Aturan menambah kesimpulan `rec_*` yang TIDAK bentrok dengan
 * field input pengguna. Semua aturan idempoten — firstOrCreate.
 *
 * Prioritas menentukan urutan evaluasi; penggabungan kesimpulan
 * rec_* dilakukan SEMANTIK (RAM/storage = nilai maksimum, processor =
 * kelas tertinggi, GPU = dedicated menang) sehingga hasil tidak
 * bergantung pada urutan eksekusi semata.
 */
class SpecificationRuleSeeder extends Seeder
{
    public function run(): void
    {
        $this->createProgrammingHeavyRules();
        $this->createGamingHeavyRules();
        $this->createGraphicsNeedRules();
        $this->createMultitaskingRules();
        $this->createSecondaryNeedsRules();
        $this->createStorageNeedRules();
        $this->createContentCreationRules();
        $this->createLightUsageRules();
    }

    /**
     * IF usage = programming AND usage_intensity = berat
     * THEN rec_processor = kelas-menengah, rec_ram_gb = 16
     */
    private function createProgrammingHeavyRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Programming Berat'],
            [
                'priority' => 120,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa programming berat (Android Studio,VM) → rekomendasi RAM 16GB, processor kelas menengah',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'programming']
        );
        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'usage_intensity', 'operator' => 'equals'],
            ['expected_value' => 'berat']
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_processor'],
            ['conclusion_value' => 'kelas-menengah']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_ram_gb'],
            ['conclusion_value' => '16']
        );
    }

    /**
     * IF usage = gaming AND usage_intensity = berat
     * THEN rec_processor = kelas-tinggi, rec_ram_gb = 16, rec_gpu = dedicated
     */
    private function createGamingHeavyRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Gaming Berat'],
            [
                'priority' => 118,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa gaming berat → rekomendasi processor kelas tinggi, RAM 16GB, GPU dedicated',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'gaming']
        );
        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'usage_intensity', 'operator' => 'equals'],
            ['expected_value' => 'berat']
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_processor'],
            ['conclusion_value' => 'kelas-tinggi']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_ram_gb'],
            ['conclusion_value' => '16']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_gpu'],
            ['conclusion_value' => 'dedicated']
        );
    }

    /**
     * IF graphics_need = tinggi
     * THEN rec_gpu = dedicated
     */
    private function createGraphicsNeedRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Kebutuhan Grafis Tinggi'],
            [
                'priority' => 115,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Kebutuhan grafis tinggi (editing video, 3D, gaming) → rekomendasi GPU dedicated',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'graphics_need', 'operator' => 'equals'],
            ['expected_value' => 'tinggi']
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_gpu'],
            ['conclusion_value' => 'dedicated']
        );
    }

    /**
     * IF multitasking = tinggi
     * THEN rec_ram_gb = 16
     */
    private function createMultitaskingRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Multitasking Tinggi'],
            [
                'priority' => 110,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa dengan kebutuhan multitasking tinggi → rekomendasi RAM 16GB',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'multitasking', 'operator' => 'equals'],
            ['expected_value' => 'tinggi']
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_ram_gb'],
            ['conclusion_value' => '16']
        );
    }

    /**
     * Rules kebutuhan tambahan (secondary_needs) — pemilihan beberapa kategori
     * sekaligus (multi-select) yang tetap kompatibel dengan kebutuhan utama.
     *
     * Aturan memakai operator 'in' dengan expected array; matchCondition('in')
     * kini memeriksa irisan elemen aktual (OR) sehingga satu/beberapa kategori
     * terpilih memicu aturan.
     *
     * Konflik RAM distir oleh kebijakan nilai maksimum di service
     * (mergeConclusion): VM/Emulator menyarankan RAM 32, lebih besar dari 16
     * dari aturan lain → 32 yang dipakai untuk batas minimum.
     */
    private function createSecondaryNeedsRules(): void
    {
        $this->createVmEmulatorRule();
        $this->createVideoEditingNeedRule();
        $this->createCad3dRule();
    }

    /**
     * IF secondary_needs IN [vm-emulator]
     * THEN rec_ram_gb = 32
     */
    private function createVmEmulatorRule(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Virtual Machine Berat'],
            [
                'priority' => 108,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa memakai virtual machine/emulator → rekomendasi RAM 32GB (batas minimum maksimum)',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'secondary_needs', 'operator' => 'in'],
            ['expected_value' => ['vm-emulator']]
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_ram_gb'],
            ['conclusion_value' => '32']
        );
    }

    /**
     * IF secondary_needs IN [video-editing]
     * THEN rec_gpu = dedicated
     */
    private function createVideoEditingNeedRule(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Kebutuhan Video Editing'],
            [
                'priority' => 106,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa mengedit video → rekomendasi GPU dedicated',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'secondary_needs', 'operator' => 'in'],
            ['expected_value' => ['video-editing']]
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_gpu'],
            ['conclusion_value' => 'dedicated']
        );
    }

    /**
     * IF secondary_needs IN [cad-3d]
     * THEN rec_gpu = dedicated, rec_processor = kelas-menengah
     */
    private function createCad3dRule(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Kebutuhan CAD/3D'],
            [
                'priority' => 104,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa memakai CAD/3D → rekomendasi GPU dedicated dan processor kelas menengah',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'secondary_needs', 'operator' => 'in'],
            ['expected_value' => ['cad-3d']]
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_gpu'],
            ['conclusion_value' => 'dedicated']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_processor'],
            ['conclusion_value' => 'kelas-menengah']
        );
    }

    /**
     * IF application IN [blender, photoshop]
     * THEN rec_storage_gb = 1000
     *
     * expected_value disimpan sebagai JSON array karena operator = IN.
     * matchCondition kini memeriksa irisan elemen aktual (OR) sehingga
     * application array maupun string memicu aturan bila ada Blender/Photoshop.
     */
    private function createStorageNeedRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Aplikasi Penyimpanan Besar'],
            [
                'priority' => 105,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Mahasiswa menggunakan Blender/Photoshop → rekomendasi storage minimal 1TB',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'application', 'operator' => 'in'],
            ['expected_value' => ['blender', 'photoshop']]
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_storage_gb'],
            ['conclusion_value' => '1000']
        );
    }

    /**
     * IF usage = content-creation AND graphics_need = sedang
     * THEN rec_processor = kelas-menengah, rec_ram_gb = 16
     */
    private function createContentCreationRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Content Creation Sedang'],
            [
                'priority' => 100,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Content creation dengan grafis sedang → rekomendasi processor kelas menengah, RAM 16GB',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'content-creation']
        );
        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'graphics_need', 'operator' => 'equals'],
            ['expected_value' => 'sedang']
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_processor'],
            ['conclusion_value' => 'kelas-menengah']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_ram_gb'],
            ['conclusion_value' => '16']
        );
    }

    /**
     * IF usage = kuliah AND graphics_need = rendah
     * THEN rec_processor = kelas-dasar, rec_storage_gb = 256, rec_gpu = integrated
     */
    private function createLightUsageRules(): void
    {
        $rule = Rule::firstOrCreate(
            ['name' => 'Kuliah Ringan'],
            [
                'priority' => 90,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Kuliah ringan tanpa grafis berat → rekomendasi spec dasar',
            ]
        );

        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'kuliah']
        );
        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'graphics_need', 'operator' => 'equals'],
            ['expected_value' => 'rendah']
        );

        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_processor'],
            ['conclusion_value' => 'kelas-dasar']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_storage_gb'],
            ['conclusion_value' => '256']
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_gpu'],
            ['conclusion_value' => 'integrated']
        );
    }
}
