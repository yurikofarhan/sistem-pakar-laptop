<?php

namespace Tests\Feature;

use App\Models\LaptopSpec;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaptopCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_create_laptop(): void
    {
        $admin = $this->admin();

        $payload = [
            'brand' => 'Asus',
            'model' => 'Vivobook 14',
            'price' => 8500000,
            'processor' => 'Intel Core i5-1235U',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'Intel Iris Xe',
            'battery_wh' => 42,
            'weight_kg' => 1.4,
        ];

        $response = $this->actingAs($admin)->post(route('admin.laptops.store'), $payload);

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertDatabaseHas('laptop_specs', ['brand' => 'Asus', 'model' => 'Vivobook 14']);
    }

    public function test_laptop_validation_fails_for_missing_required_fields(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.laptops.create'))
            ->post(route('admin.laptops.store'), []);

        $response->assertRedirect(route('admin.laptops.create'));
        $response->assertSessionHasErrors(['brand', 'model', 'price', 'processor', 'ram_gb', 'storage_gb', 'graphics', 'weight_kg']);
    }

    public function test_laptop_validation_fails_for_negative_price(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.laptops.create'))
            ->post(route('admin.laptops.store'), [
                'brand' => 'Asus',
                'model' => 'X',
                'price' => -1,
                'processor' => 'i5',
                'ram_gb' => 8,
                'storage_gb' => 256,
                'graphics' => 'Integrated',
                'weight_kg' => 1.5,
            ]);

        $response->assertSessionHasErrors('price');
    }

    public function test_admin_can_update_laptop(): void
    {
        $admin = $this->admin();
        $spec = LaptopSpec::create([
            'brand' => 'Lenovo',
            'model' => 'IdeaPad 3',
            'price' => 7000000,
            'processor' => 'AMD Ryzen 5',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'Integrated',
            'weight_kg' => 1.7,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.laptops.update', $spec), [
            'brand' => 'Lenovo',
            'model' => 'IdeaPad 5',
            'price' => 9500000,
            'processor' => 'AMD Ryzen 7',
            'ram_gb' => 16,
            'storage_gb' => 1024,
            'graphics' => 'Integrated',
            'weight_kg' => 1.5,
        ]);

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertDatabaseHas('laptop_specs', [
            'id' => $spec->id,
            'model' => 'IdeaPad 5',
            'price' => 9500000,
        ]);
    }

    public function test_admin_can_deactivate_laptop(): void
    {
        $admin = $this->admin();
        $spec = LaptopSpec::create([
            'brand' => 'HP',
            'model' => 'Pavilion',
            'price' => 8000000,
            'processor' => 'i5',
            'ram_gb' => 8,
            'storage_gb' => 512,
            'graphics' => 'Integrated',
            'weight_kg' => 1.8,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.laptops.destroy', $spec));

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertDatabaseHas('laptop_specs', [
            'id' => $spec->id,
            'is_active' => false,
        ]);
    }

    public function test_laptops_index_supports_search(): void
    {
        $admin = $this->admin();

        LaptopSpec::create([
            'brand' => 'Asus',
            'model' => 'ZenBook',
            'price' => 12000000,
            'processor' => 'i7',
            'ram_gb' => 16,
            'storage_gb' => 1024,
            'graphics' => 'Integrated',
            'weight_kg' => 1.2,
        ]);
        LaptopSpec::create([
            'brand' => 'Acer',
            'model' => 'Aspire',
            'price' => 6000000,
            'processor' => 'i3',
            'ram_gb' => 4,
            'storage_gb' => 256,
            'graphics' => 'Integrated',
            'weight_kg' => 1.9,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laptops.index', ['search' => 'Asus']));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Laptop/Index')
            ->has('specs.data', 1)
        );
    }
}
