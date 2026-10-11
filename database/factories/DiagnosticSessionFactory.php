<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DiagnosticSession>
 */
class DiagnosticSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'input_facts' => [
                'brand' => fake()->randomElement(['ASUS', 'Lenovo', 'Acer', 'any']),
                'processor' => fake()->randomElement(['Intel Core i3', 'Intel Core i5', 'AMD Ryzen 5']),
                'ram_gb' => fake()->randomElement(['8', '16', '32']),
                'storage_gb' => fake()->randomElement(['256', '512', '1000']),
                'budget_range' => fake()->randomElement(['< 10000000', '10000000 - 15000000', '> 15000000']),
                'usage' => fake()->randomElement(['kuliah', 'programming', 'gaming', 'content-creation']),
                'portability' => fake()->randomElement(['high', 'medium', 'low']),
            ],
            'inference_result' => [
                'log' => [],
                'final_facts' => [],
                'iterations' => 1,
            ],
            'status' => 'completed',
            // Hanya fixture sesi LAMA (pra-FC murni) untuk uji kompatibilitas
            // baca. Diagnosis baru selalu mengisi score NULL lewat controller.
            'score' => fake()->numberBetween(50, 100),
        ];
    }
}
