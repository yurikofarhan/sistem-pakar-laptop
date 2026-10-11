<?php

namespace Database\Seeders;

use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleConclusion;
use App\Models\LaptopSpec;
use Illuminate\Database\Seeder;

class DiagnosticSessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create laptop specs
        $specs = [
            [
                'brand' => 'Lenovo',
                'model' => 'ThinkPad X1 Carbon',
                'price' => 12000000,
                'processor' => 'Intel Core i7',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'Integrated',
                'battery_wh' => 57,
                'weight_kg' => 1.12,
                'is_active' => true,
            ],
            [
                'brand' => 'Dell',
                'model' => 'Inspiron 14',
                'price' => 7500000,
                'processor' => 'Intel Core i5',
                'ram_gb' => 8,
                'storage_gb' => 256,
                'graphics' => 'Integrated',
                'battery_wh' => 42,
                'weight_kg' => 1.7,
                'is_active' => true,
            ],
            [
                'brand' => 'HP',
                'model' => 'Pavilion 15',
                'price' => 9000000,
                'processor' => 'AMD Ryzen 5',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'NVIDIA GTX 1650',
                'battery_wh' => 41,
                'weight_kg' => 1.77,
                'is_active' => true,
            ],
            [
                'brand' => 'ASUS',
                'model' => 'Vivobook S15',
                'price' => 8500000,
                'processor' => 'Intel Core i5',
                'ram_gb' => 8,
                'storage_gb' => 512,
                'graphics' => 'Integrated',
                'battery_wh' => 56,
                'weight_kg' => 1.7,
                'is_active' => true,
            ],
            [
                'brand' => 'Acer',
                'model' => 'Nitro 5',
                'price' => 10500000,
                'processor' => 'Intel Core i5',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'NVIDIA GTX 1650',
                'battery_wh' => 51,
                'weight_kg' => 2.5,
                'is_active' => true,
            ],
        ];

        foreach ($specs as $spec) {
            LaptopSpec::firstOrCreate(['model' => $spec['model']], $spec);
        }

        // Create rules
        Rule::where('name', 'Mahasiswa Teknik')->delete();
        Rule::where('name', 'Mahasiswa Desain')->delete();
        Rule::where('name', 'Mahasiswa Bisnis')->delete();
        Rule::where('name', 'Mahasiswa Komputer')->delete();
        Rule::where('name', 'Mahasiswa Multimeda')->delete();

        // Rule 1: Teknik (high ram, good storage, decent processor)
        $rule1 = Rule::create([
            'name' => 'Mahasiswa Teknik',
            'description' => 'Untuk mahasiswa jurusan teknik yang butuh performa stabil',
            'priority' => 10,
            'is_active' => true,
        ]);

        RuleCondition::create([
            'rule_id' => $rule1->id,
            'fact_key' => 'jurusan',
            'operator' => 'equals',
            'expected_value' => 'teknik',
        ]);
        RuleCondition::create([
            'rule_id' => $rule1->id,
            'fact_key' => 'budget',
            'operator' => 'greater_than_or_equal',
            'expected_value' => 7000000,
        ]);

        RuleConclusion::create([
            'rule_id' => $rule1->id,
            'conclusion_code' => 'use_case',
            'conclusion_value' => 'general-purpose',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule1->id,
            'conclusion_code' => 'ram_minimum',
            'conclusion_value' => 16,
        ]);
        RuleConclusion::create([
            'rule_id' => $rule1->id,
            'conclusion_code' => 'storage_minimum',
            'conclusion_value' => 512,
        ]);

        // Rule 2: Desain (high ram, good graphics, decent processor)
        $rule2 = Rule::create([
            'name' => 'Mahasiswa Desain',
            'description' => 'Untuk mahasiswa jurusan desain yang butuh rendering',
            'priority' => 9,
            'is_active' => true,
        ]);

        RuleCondition::create([
            'rule_id' => $rule2->id,
            'fact_key' => 'jurusan',
            'operator' => 'equals',
            'expected_value' => 'desain',
        ]);
        RuleCondition::create([
            'rule_id' => $rule2->id,
            'fact_key' => 'ram_minimum',
            'operator' => 'greater_than_or_equal',
            'expected_value' => 16,
        ]);

        RuleConclusion::create([
            'rule_id' => $rule2->id,
            'conclusion_code' => 'use_case',
            'conclusion_value' => 'design',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule2->id,
            'conclusion_code' => 'graphics_required',
            'conclusion_value' => 'dedicated',
        ]);

        // Rule 3: Bisnis (portable, good battery)
        $rule3 = Rule::create([
            'name' => 'Mahasiswa Bisnis',
            'description' => 'Untuk mahasiswa jurusan bisnis yang sering mobilitas',
            'priority' => 8,
            'is_active' => true,
        ]);

        RuleCondition::create([
            'rule_id' => $rule3->id,
            'fact_key' => 'jurusan',
            'operator' => 'equals',
            'expected_value' => 'bisnis',
        ]);
        RuleCondition::create([
            'rule_id' => $rule3->id,
            'fact_key' => 'portable',
            'operator' => 'equals',
            'expected_value' => true,
        ]);

        RuleConclusion::create([
            'rule_id' => $rule3->id,
            'conclusion_code' => 'use_case',
            'conclusion_value' => 'business',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule3->id,
            'conclusion_code' => 'battery_minimum',
            'conclusion_value' => 50,
        ]);

        // Rule 4: Komputer (high ram, powerful processor)
        $rule4 = Rule::create([
            'name' => 'Mahasiswa Komputer',
            'description' => 'Untuk mahasiswa jurusan komputer/Ilmu Komputer',
            'priority' => 7,
            'is_active' => true,
        ]);

        RuleCondition::create([
            'rule_id' => $rule4->id,
            'fact_key' => 'jurusan',
            'operator' => 'equals',
            'expected_value' => 'komputer',
        ]);
        RuleCondition::create([
            'rule_id' => $rule4->id,
            'fact_key' => 'processor_required',
            'operator' => 'equals',
            'expected_value' => 'high-end',
        ]);

        RuleConclusion::create([
            'rule_id' => $rule4->id,
            'conclusion_code' => 'use_case',
            'conclusion_value' => 'programming',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule4->id,
            'conclusion_code' => 'ram_minimum',
            'conclusion_value' => 16,
        ]);

        // Rule 5: Multimeda (graphics, storage, ram)
        $rule5 = Rule::create([
            'name' => 'Mahasiswa Multimeda',
            'description' => 'Untuk mahasiswa jurusan multimeda',
            'priority' => 6,
            'is_active' => true,
        ]);

        RuleCondition::create([
            'rule_id' => $rule5->id,
            'fact_key' => 'jurusan',
            'operator' => 'equals',
            'expected_value' => 'multimeda',
        ]);
        RuleCondition::create([
            'rule_id' => $rule5->id,
            'fact_key' => 'graphics_required',
            'operator' => 'equals',
            'expected_value' => 'dedicated',
        ]);

        RuleConclusion::create([
            'rule_id' => $rule5->id,
            'conclusion_code' => 'use_case',
            'conclusion_value' => 'multimedia',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule5->id,
            'conclusion_code' => 'storage_minimum',
            'conclusion_value' => 512,
        ]);
        RuleConclusion::create([
            'rule_id' => $rule5->id,
            'conclusion_code' => 'ram_minimum',
            'conclusion_value' => 8,
        ]);
    }
}
