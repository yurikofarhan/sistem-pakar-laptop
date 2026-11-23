<?php

namespace Database\Seeders;

use App\Models\Rule;
use App\Models\RuleConclusion;
use App\Models\RuleCondition;
use Illuminate\Database\Seeder;

/**
 * Comprehensive Rule Set - 80 rule tambahan untuk coverage lengkap.
 * Total ~100 rule dengan yang sudah ada.
 */
class ComprehensiveRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            // ============================================================
            // USAGE + INTENSITY COMBINATIONS (12 rule)
            // ============================================================
            [
                'name' => 'Kuliah Ringan - Spec Entry',
                'description' => 'Mahasiswa kuliah dengan penggunaan ringan',
                'priority' => 40,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'ringan'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-dasar', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 256, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Kuliah Sedang - Spec Mid',
                'description' => 'Mahasiswa kuliah dengan penggunaan sedang',
                'priority' => 45,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'sedang'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Kuliah Berat - Spec High',
                'description' => 'Mahasiswa kuliah dengan banyak aplikasi berat',
                'priority' => 50,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'berat'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.85],
                ],
            ],

            [
                'name' => 'Programming Ringan - Entry Dev',
                'description' => 'Developer ringan, coding sederhana',
                'priority' => 40,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'ringan'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 256, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Programming Sedang - Mid Dev',
                'description' => 'Developer dengan projek sedang',
                'priority' => 50,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'sedang'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Programming Berat - Pro Dev',
                'description' => 'Developer profesional, multi-project',
                'priority' => 60,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'berat'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],

            [
                'name' => 'Gaming Ringan - Casual',
                'description' => 'Gaming casual, game ringan',
                'priority' => 45,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'gaming'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'ringan'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Gaming Sedang - Enthusiast',
                'description' => 'Gaming enthusiast, game AAA 1080p',
                'priority' => 55,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'gaming'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'sedang'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                ],
            ],
            [
                'name' => 'Gaming Berat - Pro Gamer',
                'description' => 'Gaming kompetitif, streaming, high FPS',
                'priority' => 65,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'gaming'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'berat'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],

            [
                'name' => 'Content Creation Ringan - Hobbyist',
                'description' => 'Content creator pemula',
                'priority' => 45,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'content-creation'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'ringan'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Content Creation Sedang - Semi-Pro',
                'description' => 'Content creator semi-profesional',
                'priority' => 55,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'content-creation'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'sedang'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Content Creation Berat - Professional',
                'description' => 'Content creator profesional, 4K editing',
                'priority' => 65,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'content-creation'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'berat'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.95],
                ],
            ],

            // ============================================================
            // APPLICATION-SPECIFIC RULES (18 rule)
            // ============================================================
            [
                'name' => 'Android Studio Heavy',
                'description' => 'Android Studio memerlukan RAM tinggi',
                'priority' => 70,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['android-studio']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Docker Containers Heavy',
                'description' => 'Docker memerlukan RAM dan processor tinggi',
                'priority' => 70,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['docker']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Blender 3D Rendering',
                'description' => 'Blender perlu GPU dedicated dan RAM tinggi',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['blender']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Photoshop Graphics',
                'description' => 'Photoshop perlu RAM dan GPU mid-high',
                'priority' => 65,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['photoshop']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'SketchUp CAD',
                'description' => 'SketchUp perlu GPU dedicated',
                'priority' => 65,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['sketchup']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Figma Design',
                'description' => 'Figma relatif ringan, RAM 8GB cukup',
                'priority' => 40,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['figma']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'VS Code Light',
                'description' => 'VS Code coding ringan',
                'priority' => 35,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['vscode']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.75],
                ],
            ],
            [
                'name' => 'MS Office Standard',
                'description' => 'MS Office relatif ringan',
                'priority' => 30,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['ms-office']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.75],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-dasar', 'confidence' => 0.7],
                ],
            ],
            [
                'name' => 'Browser Heavy Multitab',
                'description' => 'Browser banyak tab perlu RAM',
                'priority' => 45,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'in', 'expected_value' => ['browser']],
                    ['fact_key' => 'multitasking', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],

            // Kombinasi aplikasi berat
            [
                'name' => 'Android Studio + Docker Combo',
                'description' => 'Kombinasi dev tools berat',
                'priority' => 80,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['android-studio', 'docker']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Photoshop + Blender Combo',
                'description' => 'Kombinasi desain dan 3D',
                'priority' => 80,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['photoshop', 'blender']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],

            // ============================================================
            // SECONDARY NEEDS OVERLAY (12 rule)
            // ============================================================
            [
                'name' => 'VM Emulator Need',
                'description' => 'Virtual machine memerlukan RAM ekstra',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['vm-emulator']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Video Editing Need',
                'description' => 'Video editing perlu GPU dan storage besar',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['video-editing']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'CAD 3D Need',
                'description' => 'CAD/3D perlu GPU workstation',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['cad-3d']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Gaming Secondary Need',
                'description' => 'Gaming sebagai kebutuhan tambahan',
                'priority' => 70,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['gaming']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Data Science Need',
                'description' => 'Data science perlu RAM dan processor tinggi',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['data-science']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.85],
                ],
            ],

            // ============================================================
            // GRAPHICS NEED SPECIFIC (6 rule)
            // ============================================================
            [
                'name' => 'Graphics Rendah - Integrated OK',
                'description' => 'Kebutuhan grafis rendah, integrated cukup',
                'priority' => 35,
                'conditions' => [
                    ['fact_key' => 'graphics_need', 'operator' => 'equals', 'expected_value' => 'rendah'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'integrated', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Graphics Sedang - Integrated Cukup',
                'description' => 'Kebutuhan grafis sedang masih dapat dipenuhi GPU terintegrasi modern',
                'priority' => 50,
                'conditions' => [
                    ['fact_key' => 'graphics_need', 'operator' => 'equals', 'expected_value' => 'sedang'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'integrated', 'confidence' => 0.7],
                ],
            ],
            [
                'name' => 'Graphics Tinggi - Dedicated High',
                'description' => 'Kebutuhan grafis tinggi wajib dedicated',
                'priority' => 65,
                'conditions' => [
                    ['fact_key' => 'graphics_need', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],

            // ============================================================
            // MULTITASKING MODIFIERS (6 rule)
            // ============================================================
            [
                'name' => 'Multitasking Tinggi - RAM Boost',
                'description' => 'Multitasking tinggi perlu RAM ekstra',
                'priority' => 60,
                'conditions' => [
                    ['fact_key' => 'multitasking', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Multitasking Sedang - RAM Standard',
                'description' => 'Multitasking sedang RAM standard',
                'priority' => 45,
                'conditions' => [
                    ['fact_key' => 'multitasking', 'operator' => 'equals', 'expected_value' => 'sedang'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                ],
            ],

            // ============================================================
            // BUDGET CONSTRAINTS (9 rule)
            // ============================================================
            [
                'name' => 'Budget Low - Entry Spec',
                'description' => 'Budget <10jt, spec entry-level',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-dasar', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'integrated', 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Budget Mid - Mid Spec',
                'description' => 'Budget 10-15jt, spec mid-range',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '10000000 - 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Budget High - Premium Spec',
                'description' => 'Budget >15jt, spec premium tersedia',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.85],
                ],
            ],

            // ============================================================
            // PORTABILITY PREFERENCES (8 rule)
            // ============================================================
            [
                'name' => 'Portability High - Lightweight',
                'description' => 'Portabilitas tinggi, laptop ringan',
                'priority' => 55,
                'conditions' => [
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'high'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 1.7, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 45, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Portability Medium - Balanced',
                'description' => 'Portabilitas sedang, balanced',
                'priority' => 40,
                'conditions' => [
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'medium'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 2.5, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 45, 'confidence' => 0.75],
                ],
            ],
            [
                'name' => 'Portability Low - Performance Priority',
                'description' => 'Portabilitas rendah, prioritas performa',
                'priority' => 30,
                'conditions' => [
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'low'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 3.0, 'confidence' => 0.7],
                ],
            ],

            // ============================================================
            // COMBINATION & EDGE CASES (6 rule)
            // ============================================================
            [
                'name' => 'Student Budget Gaming',
                'description' => 'Mahasiswa budget rendah tapi mau gaming',
                'priority' => 70,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['gaming']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.75],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.75],
                ],
            ],
            [
                'name' => 'Developer with Gaming',
                'description' => 'Developer yang juga gaming',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['gaming']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Mobile Workstation',
                'description' => 'Performa tinggi dengan portabilitas',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'high'],
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'berat'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 1.8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 50, 'confidence' => 0.85],
                ],
            ],

            // ============================================================
            // BATCH 2: BUDGET × USAGE COMBINATIONS (12 rule)
            // ============================================================
            [
                'name' => 'Kuliah + Budget Low',
                'description' => 'Mahasiswa kuliah budget terbatas',
                'priority' => 90,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-dasar', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 256, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'integrated', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Kuliah + Budget High',
                'description' => 'Mahasiswa kuliah budget tinggi',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Programming + Budget Low',
                'description' => 'Programming budget terbatas',
                'priority' => 90,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Programming + Budget High',
                'description' => 'Programming budget tinggi',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Gaming + Budget Low',
                'description' => 'Gaming budget terbatas',
                'priority' => 90,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'gaming'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Gaming + Budget High',
                'description' => 'Gaming budget tinggi',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'gaming'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Content Creation + Budget Low',
                'description' => 'Content creation budget terbatas',
                'priority' => 90,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'content-creation'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Content Creation + Budget High',
                'description' => 'Content creation budget tinggi',
                'priority' => 85,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'content-creation'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],

            // ============================================================
            // BATCH 2: APPLICATION PAIRS (8 rule)
            // ============================================================
            [
                'name' => 'VS Code + Docker',
                'description' => 'Development dengan container',
                'priority' => 78,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['vscode', 'docker']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Figma + Photoshop',
                'description' => 'Desain UI dan edit foto',
                'priority' => 72,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['figma', 'photoshop']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'SketchUp + Blender',
                'description' => '3D modeling dan rendering',
                'priority' => 80,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['sketchup', 'blender']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Android Studio + VS Code',
                'description' => 'Mobile dan web development',
                'priority' => 75,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['android-studio', 'vscode']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Photoshop + Figma + Browser',
                'description' => 'Desain web lengkap',
                'priority' => 76,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['photoshop', 'figma', 'browser']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'MS Office + Browser Only',
                'description' => 'Penggunaan office ringan',
                'priority' => 25,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['ms-office', 'browser']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-dasar', 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Docker + Blender',
                'description' => 'Container dan 3D rendering',
                'priority' => 82,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['docker', 'blender']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Android Studio + Blender',
                'description' => 'Mobile dev dan 3D',
                'priority' => 82,
                'conditions' => [
                    ['fact_key' => 'application', 'operator' => 'contains_all', 'expected_value' => ['android-studio', 'blender']],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],

            // ============================================================
            // BATCH 2: SECONDARY NEED + BUDGET (6 rule)
            // ============================================================
            [
                'name' => 'Video Editing + Budget Low',
                'description' => 'Video editing budget terbatas',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['video-editing']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'CAD 3D + Budget High',
                'description' => 'CAD/3D budget tinggi',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['cad-3d']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                ],
            ],
            [
                'name' => 'Data Science + Budget High',
                'description' => 'Data science budget tinggi',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['data-science']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'VM Emulator + Budget Low',
                'description' => 'VM budget terbatas',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['vm-emulator']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 512, 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Video Editing + Budget High',
                'description' => 'Video editing budget tinggi',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['video-editing']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.95],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.95],
                ],
            ],
            [
                'name' => 'Data Science + Budget Low',
                'description' => 'Data science budget terbatas',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'secondary_needs', 'operator' => 'in', 'expected_value' => ['data-science']],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.8],
                ],
            ],

            // ============================================================
            // BATCH 2: PORTABILITY + USAGE (4 rule)
            // ============================================================
            [
                'name' => 'Programming + High Portability',
                'description' => 'Developer mobile, sering bawa laptop',
                'priority' => 70,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'programming'],
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'high'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 1.7, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 45, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Kuliah + High Portability',
                'description' => 'Mahasiswa sering bawa laptop',
                'priority' => 62,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'high'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 1.7, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 45, 'confidence' => 0.85],
                ],
            ],
            [
                'name' => 'Gaming + Low Portability',
                'description' => 'Gaming desktop replacement',
                'priority' => 62,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'gaming'],
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'low'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 3.0, 'confidence' => 0.75],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'Content Creation + High Portability',
                'description' => 'Content creator mobile',
                'priority' => 70,
                'conditions' => [
                    ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'content-creation'],
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'high'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 1.8, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 50, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.85],
                ],
            ],

            // ============================================================
            // BATCH 2: EDGE CASES (4 rule)
            // ============================================================
            [
                'name' => 'Budget Low + Graphics Tinggi Conflict',
                'description' => 'Budget terbatas tapi butuh grafis tinggi',
                'priority' => 92,
                'conditions' => [
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                    ['fact_key' => 'graphics_need', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 0.75],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 8, 'confidence' => 0.75],
                ],
            ],
            [
                'name' => 'Budget Low + Multitasking Tinggi',
                'description' => 'Budget terbatas tapi multitasking tinggi',
                'priority' => 90,
                'conditions' => [
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '< 10000000'],
                    ['fact_key' => 'multitasking', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.8],
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-menengah', 'confidence' => 0.8],
                ],
            ],
            [
                'name' => 'Budget High + Portability High',
                'description' => 'Budget tinggi dengan mobilitas tinggi',
                'priority' => 88,
                'conditions' => [
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                    ['fact_key' => 'portability', 'operator' => 'equals', 'expected_value' => 'high'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 0.9],
                    ['conclusion_code' => 'rec_weight_kg', 'value' => 1.7, 'confidence' => 0.85],
                    ['conclusion_code' => 'rec_battery_wh', 'value' => 50, 'confidence' => 0.9],
                ],
            ],
            [
                'name' => 'All Needs Max - Workstation',
                'description' => 'Kebutuhan maksimal semua aspek',
                'priority' => 95,
                'conditions' => [
                    ['fact_key' => 'usage_intensity', 'operator' => 'equals', 'expected_value' => 'berat'],
                    ['fact_key' => 'graphics_need', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                    ['fact_key' => 'multitasking', 'operator' => 'equals', 'expected_value' => 'tinggi'],
                    ['fact_key' => 'budget_range', 'operator' => 'equals', 'expected_value' => '> 15000000'],
                ],
                'conclusions' => [
                    ['conclusion_code' => 'rec_processor', 'value' => 'kelas-tinggi', 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_ram_gb', 'value' => 16, 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_gpu', 'value' => 'dedicated', 'confidence' => 1.0],
                    ['conclusion_code' => 'rec_storage_gb', 'value' => 1024, 'confidence' => 0.95],
                ],
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($rules as $ruleData) {
            $existingRule = Rule::where('name', $ruleData['name'])->first();
            if ($existingRule !== null) {
                $skipped++;
                Rule::whereKey($existingRule->id)->update([
                    'description' => $ruleData['description'],
                    'priority' => $ruleData['priority'],
                    'is_active' => true,
                    'activation' => 'once',
                ]);
            }

            $rule = Rule::firstOrCreate(
                ['name' => $ruleData['name']],
                [
                    'description' => $ruleData['description'],
                    'priority' => $ruleData['priority'],
                    'is_active' => true,
                    'activation' => 'once',
                ],
            );

            foreach ($ruleData['conditions'] as $conditionData) {
                $conditions = $rule->conditions()
                    ->where('fact_key', $conditionData['fact_key'])
                    ->where('operator', $conditionData['operator'])
                    ->get();
                $expectedValue = $conditionData['expected_value'];
                $matchingCondition = $conditions->first(
                    fn (RuleCondition $condition): bool => $condition->expected_value === $expectedValue,
                );

                if ($matchingCondition !== null) {
                    $conditions
                        ->reject(fn (RuleCondition $condition): bool => $condition->is($matchingCondition))
                        ->each->delete();

                    continue;
                }

                if (in_array($conditionData['fact_key'], ['application', 'secondary_needs'], true)
                    && $conditionData['operator'] === 'contains_all') {
                    $legacyValues = is_array($expectedValue) ? $expectedValue : [$expectedValue];
                    $legacyConditions = $rule->conditions()
                        ->where('fact_key', $conditionData['fact_key'])
                        ->where('operator', 'in')
                        ->get()
                        ->filter(fn (RuleCondition $condition): bool => array_intersect(
                            (array) $condition->expected_value,
                            $legacyValues,
                        ) !== []);

                    if ($legacyConditions->count() === count($legacyValues)) {
                        $legacyConditions->each->delete();
                    } else {
                        $legacyCondition = $legacyConditions->first();
                        if ($legacyCondition !== null) {
                            $legacyCondition->operator = 'contains_all';
                            $legacyCondition->expected_value = $expectedValue;
                            $legacyCondition->saveOrFail();
                            $legacyConditions
                                ->reject(fn (RuleCondition $condition): bool => $condition->is($legacyCondition))
                                ->each->delete();

                            continue;
                        }
                    }
                }

                $condition = new RuleCondition([
                    'fact_key' => $conditionData['fact_key'],
                    'operator' => $conditionData['operator'],
                    'expected_value' => $expectedValue,
                ]);
                $condition->rule()->associate($rule);
                $condition->saveOrFail();
            }

            foreach ($ruleData['conclusions'] as $conclusionData) {
                $existingConclusions = $rule->conclusions()
                    ->where('conclusion_code', $conclusionData['conclusion_code'])
                    ->get();
                $expectedConclusionValue = $conclusionData['value'];
                $matchingConclusion = $existingConclusions->first(
                    fn (RuleConclusion $conclusion): bool => $this->conclusionValuesMatch(
                        $conclusion->conclusion_value,
                        $expectedConclusionValue,
                    ),
                );

                if ($matchingConclusion !== null) {
                    $existingConclusions
                        ->reject(fn (RuleConclusion $conclusion): bool => $conclusion->is($matchingConclusion))
                        ->each->delete();

                    continue;
                }

                $conclusion = $existingConclusions->first();
                if ($conclusion === null) {
                    $conclusion = new RuleConclusion([
                        'conclusion_code' => $conclusionData['conclusion_code'],
                    ]);
                    $conclusion->rule()->associate($rule);
                }

                $conclusion->conclusion_value = $expectedConclusionValue;
                $conclusion->saveOrFail();
                $existingConclusions
                    ->reject(fn (RuleConclusion $existingConclusion): bool => $existingConclusion->is($conclusion))
                    ->each->delete();
            }

            if ($existingRule === null) {
                $created++;
            }
        }

        $this->command->info("✓ Comprehensive rules: {$created} created, {$skipped} skipped (sudah ada).");
    }

    private function conclusionValuesMatch(mixed $storedValue, mixed $expectedValue): bool
    {
        if (is_string($storedValue) && str_starts_with($storedValue, '"')) {
            $storedValue = json_decode($storedValue, true);
        }

        return $storedValue === $expectedValue
            || (is_numeric($storedValue) && is_numeric($expectedValue) && (float) $storedValue === (float) $expectedValue);
    }
}
