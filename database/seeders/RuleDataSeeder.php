<?php

namespace Database\Seeders;

use App\Models\Rule;
use Illuminate\Database\Seeder;

class RuleDataSeeder extends Seeder
{
    public function run(): void
    {
        // Rule 1: Budget laptop untuk kuliah
        $rule1 = Rule::firstOrCreate(
            ['name' => 'Budget Student Laptop'],
            [
                'priority' => 100,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Laptop budget untuk mahasiswa kuliah ringan',
            ]
        );

        $rule1->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'kuliah']
        );

        $rule1->conditions()->firstOrCreate(
            ['fact_key' => 'budget_range', 'operator' => 'equals'],
            ['expected_value' => '< 10000000']
        );

        $rule1->conclusions()->firstOrCreate(
            ['conclusion_code' => 'laptop_category'],
            ['conclusion_value' => 'budget_student']
        );

        // Rule 2: Mid-range student laptop
        $rule2 = Rule::firstOrCreate(
            ['name' => 'Mid-range Student Laptop'],
            [
                'priority' => 95,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Laptop mid-range untuk mahasiswa',
            ]
        );

        $rule2->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'kuliah']
        );

        $rule2->conditions()->firstOrCreate(
            ['fact_key' => 'budget_range', 'operator' => 'equals'],
            ['expected_value' => '10000000 - 15000000']
        );

        $rule2->conclusions()->firstOrCreate(
            ['conclusion_code' => 'laptop_category'],
            ['conclusion_value' => 'midrange_student']
        );

        // Rule 3: Programming laptop
        $rule3 = Rule::firstOrCreate(
            ['name' => 'Programming Laptop'],
            [
                'priority' => 90,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Laptop untuk programming dan development',
            ]
        );

        $rule3->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'programming']
        );

        $rule3->conditions()->firstOrCreate(
            ['fact_key' => 'ram_gb', 'operator' => 'greater_than_or_equal'],
            ['expected_value' => '16']
        );

        $rule3->conclusions()->firstOrCreate(
            ['conclusion_code' => 'laptop_category'],
            ['conclusion_value' => 'programming']
        );

        // Rule 4: Gaming laptop
        $rule4 = Rule::firstOrCreate(
            ['name' => 'Gaming Laptop'],
            [
                'priority' => 85,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Laptop untuk gaming',
            ]
        );

        $rule4->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'gaming']
        );

        $rule4->conditions()->firstOrCreate(
            ['fact_key' => 'budget_range', 'operator' => 'equals'],
            ['expected_value' => '> 15000000']
        );

        $rule4->conclusions()->firstOrCreate(
            ['conclusion_code' => 'laptop_category'],
            ['conclusion_value' => 'gaming']
        );

        // Rule 5: Content creation laptop
        $rule5 = Rule::firstOrCreate(
            ['name' => 'Content Creation Laptop'],
            [
                'priority' => 80,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Laptop untuk content creation',
            ]
        );

        $rule5->conditions()->firstOrCreate(
            ['fact_key' => 'usage', 'operator' => 'equals'],
            ['expected_value' => 'content-creation']
        );

        $rule5->conditions()->firstOrCreate(
            ['fact_key' => 'ram_gb', 'operator' => 'greater_than_or_equal'],
            ['expected_value' => '16']
        );

        $rule5->conclusions()->firstOrCreate(
            ['conclusion_code' => 'laptop_category'],
            ['conclusion_value' => 'content_creation']
        );

        // Rule 6: Portable laptop preference
        $rule6 = Rule::firstOrCreate(
            ['name' => 'Portable Laptop'],
            [
                'priority' => 75,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Laptop portabel dan ringan',
            ]
        );

        $rule6->conditions()->firstOrCreate(
            ['fact_key' => 'portability', 'operator' => 'equals'],
            ['expected_value' => 'high']
        );

        $rule6->conclusions()->firstOrCreate(
            ['conclusion_code' => 'weight_preference'],
            ['conclusion_value' => 'lightweight']
        );

        // Rule 7: Brand ASUS preference
        $rule7 = Rule::firstOrCreate(
            ['name' => 'ASUS Brand Preference'],
            [
                'priority' => 70,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Preferensi brand ASUS',
            ]
        );

        $rule7->conditions()->firstOrCreate(
            ['fact_key' => 'brand', 'operator' => 'equals'],
            ['expected_value' => 'ASUS']
        );

        $rule7->conclusions()->firstOrCreate(
            ['conclusion_code' => 'brand_preference'],
            ['conclusion_value' => 'ASUS']
        );

        // Rule 8: Brand Lenovo preference
        $rule8 = Rule::firstOrCreate(
            ['name' => 'Lenovo Brand Preference'],
            [
                'priority' => 65,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Preferensi brand Lenovo',
            ]
        );

        $rule8->conditions()->firstOrCreate(
            ['fact_key' => 'brand', 'operator' => 'equals'],
            ['expected_value' => 'Lenovo']
        );

        $rule8->conclusions()->firstOrCreate(
            ['conclusion_code' => 'brand_preference'],
            ['conclusion_value' => 'Lenovo']
        );

        // Rule 9: Brand Acer preference
        $rule9 = Rule::firstOrCreate(
            ['name' => 'Acer Brand Preference'],
            [
                'priority' => 60,
                'is_active' => true,
                'activation' => 'once',
                'description' => 'Preferensi brand Acer',
            ]
        );

        $rule9->conditions()->firstOrCreate(
            ['fact_key' => 'brand', 'operator' => 'equals'],
            ['expected_value' => 'Acer']
        );

        $rule9->conclusions()->firstOrCreate(
            ['conclusion_code' => 'brand_preference'],
            ['conclusion_value' => 'Acer']
        );
    }
}
