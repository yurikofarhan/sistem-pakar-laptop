<?php

namespace Database\Factories;

use App\Models\LaptopSpec;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaptopSpec>
 */
class LaptopSpecFactory extends Factory
{
    protected $model = LaptopSpec::class;

    public function definition(): array
    {
        return [
            'brand' => fake()->randomElement(['ASUS', 'Lenovo', 'Acer', 'Dell', 'HP']),
            'model' => fake()->unique()->bothify('Model-####'),
            'price' => fake()->numberBetween(8000000, 22000000),
            'processor' => fake()->randomElement(['Intel Core i3', 'Intel Core i5', 'Intel Core i7', 'AMD Ryzen 5']),
            'ram_gb' => fake()->randomElement([8, 16, 32]),
            'storage_gb' => fake()->randomElement([256, 512, 1024]),
            'graphics' => fake()->randomElement(['Intel UHD', 'Intel Iris', 'NVIDIA GTX', 'NVIDIA RTX']),
            'battery_wh' => fake()->randomFloat(1, 40, 90),
            'weight_kg' => fake()->randomFloat(1, 1.2, 2.5),
            'is_active' => true,
            'verification_status' => 'verified',
        ];
    }
}
