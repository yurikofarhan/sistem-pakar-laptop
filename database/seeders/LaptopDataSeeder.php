<?php

namespace Database\Seeders;

use App\Models\LaptopSpec;
use Illuminate\Database\Seeder;

class LaptopDataSeeder extends Seeder
{
    public function run(): void
    {
        // Laptop Budget < 10jt
        LaptopSpec::firstOrCreate(
            ['brand' => 'ASUS', 'model' => 'VivoBook 14 A416'],
            [
                'price' => 6500000,
                'processor' => 'Intel Core i3',
                'ram_gb' => 4,
                'storage_gb' => 256,
                'graphics' => 'Intel UHD Graphics',
                'battery_wh' => 37,
                'weight_kg' => 1.6,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Acer', 'model' => 'Aspire 3 A314'],
            [
                'price' => 7500000,
                'processor' => 'Intel Core i3',
                'ram_gb' => 8,
                'storage_gb' => 256,
                'graphics' => 'Intel UHD Graphics',
                'battery_wh' => 36,
                'weight_kg' => 1.7,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Lenovo', 'model' => 'IdeaPad Slim 3'],
            [
                'price' => 8500000,
                'processor' => 'AMD Ryzen 3 5300U (5000 Series)',
                'ram_gb' => 8,
                'storage_gb' => 512,
                'graphics' => 'AMD Radeon Graphics',
                'battery_wh' => 45,
                'weight_kg' => 1.4,
                'is_active' => true,
            ]
        );

        // Laptop Mid-range 10-15jt
        LaptopSpec::firstOrCreate(
            ['brand' => 'ASUS', 'model' => 'ZenBook 14 UX425'],
            [
                'price' => 12500000,
                'processor' => 'Intel Core i5-1135G7 (11th Gen)',
                'ram_gb' => 8,
                'storage_gb' => 512,
                'graphics' => 'Intel Iris Xe Graphics',
                'battery_wh' => 67,
                'weight_kg' => 1.2,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Lenovo', 'model' => 'ThinkPad E14'],
            [
                'price' => 13000000,
                'processor' => 'Intel Core i5-1135G7 (11th Gen)',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'Intel Iris Xe Graphics',
                'battery_wh' => 45,
                'weight_kg' => 1.6,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Acer', 'model' => 'Swift 3 SF314'],
            [
                'price' => 11500000,
                'processor' => 'AMD Ryzen 5 5500U (5000 Series)',
                'ram_gb' => 8,
                'storage_gb' => 512,
                'graphics' => 'AMD Radeon Graphics',
                'battery_wh' => 56,
                'weight_kg' => 1.2,
                'is_active' => true,
            ]
        );

        // Laptop High-end > 15jt
        LaptopSpec::firstOrCreate(
            ['brand' => 'ASUS', 'model' => 'ROG Zephyrus G14'],
            [
                'price' => 24000000,
                'processor' => 'AMD Ryzen 5 5500U (5000 Series)',
                'ram_gb' => 16,
                'storage_gb' => 1000,
                'graphics' => 'NVIDIA GeForce RTX 3050',
                'battery_wh' => 76,
                'weight_kg' => 1.7,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'ASUS', 'model' => 'TUF Gaming A15'],
            [
                'price' => 18500000,
                'processor' => 'Intel Core i7-11800H (11th Gen)',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'NVIDIA GeForce RTX 3050',
                'battery_wh' => 90,
                'weight_kg' => 2.3,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Lenovo', 'model' => 'Legion 5 Pro'],
            [
                'price' => 22000000,
                'processor' => 'Intel Core i7-11800H (11th Gen)',
                'ram_gb' => 16,
                'storage_gb' => 1000,
                'graphics' => 'NVIDIA GeForce RTX 3060',
                'battery_wh' => 80,
                'weight_kg' => 2.5,
                'is_active' => true,
            ]
        );

        LaptopSpec::firstOrCreate(
            ['brand' => 'Acer', 'model' => 'Predator Helios 300'],
            [
                'price' => 20000000,
                'processor' => 'Intel Core i7-11800H (11th Gen)',
                'ram_gb' => 16,
                'storage_gb' => 512,
                'graphics' => 'NVIDIA GeForce RTX 3060',
                'battery_wh' => 59,
                'weight_kg' => 2.3,
                'is_active' => true,
            ]
        );

        // Programming laptops
        LaptopSpec::firstOrCreate(
            ['brand' => 'Lenovo', 'model' => 'ThinkPad X1 Carbon'],
            [
                'price' => 28000000,
                'processor' => 'Intel Core i7-11800H (11th Gen)',
                'ram_gb' => 32,
                'storage_gb' => 1000,
                'graphics' => 'Intel Iris Xe Graphics',
                'battery_wh' => 57,
                'weight_kg' => 1.1,
                'is_active' => true,
            ]
        );
    }
}
