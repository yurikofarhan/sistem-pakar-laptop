<?php

namespace Database\Seeders;

use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleConclusion;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExampleDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Laptop specs
        LaptopSpec::firstOrCreate(
            ['brand' => 'Asus', 'model' => 'ROG Strix', 'price' => 12000000, 'processor' => 'Intel Core i5', 'ram_gb' => 8, 'storage_gb' => 512, 'graphics' => 'Integrated', 'weight_kg' => 2.0],
            ['is_active' => true]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Acer', 'model' => 'Predator Helios', 'price' => 25000000, 'processor' => 'Intel Core i7', 'ram_gb' => 16, 'storage_gb' => 1024, 'graphics' => 'NVIDIA', 'weight_kg' => 2.5],
            ['is_active' => true]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Lenovo', 'model' => 'ThinkPad X1', 'price' => 15000000, 'processor' => 'AMD Ryzen 5', 'ram_gb' => 8, 'storage_gb' => 512, 'graphics' => 'Integrated', 'weight_kg' => 1.2],
            ['is_active' => true]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'HP', 'model' => 'EliteBook', 'price' => 18000000, 'processor' => 'Intel Core i5', 'ram_gb' => 16, 'storage_gb' => 512, 'graphics' => 'Integrated', 'weight_kg' => 1.5],
            ['is_active' => true]
        );

        // Rules
        $rule1 = Rule::firstOrCreate(
            ['name' => 'Budget Gaming Laptop'],
            ['priority' => 100, 'is_active' => true, 'description' => 'Rekomendasi laptop gaming budget']
        );

        $rule1 = Rule::firstOrCreate(
            ['name' => 'Budget Gaming Laptop'],
            ['priority' => 100, 'is_active' => true, 'description' => 'Rekomendasi laptop gaming budget']
        );

        $rule1->conditions()->firstOrCreate(
            ['fact_key' => 'budget_range', 'operator' => 'in'],
            ['expected_value' => ['< 10000000', '10000000 - 15000000']]
        );

        $rule1->conclusions()->firstOrCreate(
            ['conclusion_code' => 'usage_target'],
            ['conclusion_value' => 'budget_gaming']
        );

        $rule2 = Rule::firstOrCreate(
            ['name' => 'High Performance Laptop'],
            ['priority' => 90, 'is_active' => true, 'description' => 'Rekomendasi laptop performa tinggi']
        );

        $rule2->conditions()->firstOrCreate(
            ['fact_key' => 'budget_range', 'operator' => 'in'],
            ['expected_value' => ['> 15000000']]
        );

        $rule2->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'in'],
            ['expected_value' => ['gaming', 'content-creation']]
        );

        $rule2->conclusions()->firstOrCreate(
            ['conclusion_code' => 'usage_target'],
            ['conclusion_value' => 'high_performance']
        );

        $rule3 = Rule::firstOrCreate(
            ['name' => 'Student Laptop'],
            ['priority' => 85, 'is_active' => true, 'description' => 'Rekomendasi laptop untuk mahasiswa']
        );

        $rule3->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'eq'],
            ['expected_value' => 'kuliah']
        );

        $rule3->conditions()->firstOrCreate(
            ['fact_key' => 'ram_gb', 'operator' => 'gte'],
            ['expected_value' => 8]
        );

        $rule3->conclusions()->firstOrCreate(
            ['conclusion_code' => 'usage_target'],
            ['conclusion_value' => 'student']
        );

        $rule4 = Rule::firstOrCreate(
            ['name' => 'Business Laptop'],
            ['priority' => 80, 'is_active' => true, 'description' => 'Rekomendasi laptop untuk bisnis']
        );

        $rule4->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'eq'],
            ['expected_value' => 'business']
        );

        $rule4->conclusions()->firstOrCreate(
            ['conclusion_code' => 'usage_target'],
            ['conclusion_value' => 'business']
        );
    }
}
