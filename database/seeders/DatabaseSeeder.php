<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'role' => 'user',
                'password' => bcrypt('password'),
            ]
        );

        $this->call([
            LaptopDataSeeder::class,
            RuleDataSeeder::class,
            SpecificationRuleSeeder::class,
            ComprehensiveRuleSeeder::class,
            ConsultationQuestionSeeder::class,
        ]);
    }
}
