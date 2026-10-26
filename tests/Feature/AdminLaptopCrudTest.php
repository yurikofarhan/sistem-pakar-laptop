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

    // ------------------------------------------------------------------
    // Aktivasi ulang + pencegahan duplikasi brand/model.
    // ------------------------------------------------------------------

    public function test_admin_can_activate_inactive_laptop(): void
    {
        $admin = $this->admin();
        $spec = LaptopSpec::create([
            'brand' => 'HP', 'model' => 'Pavilion', 'price' => 9000000,
            'processor' => 'i5', 'ram_gb' => 8, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.8, 'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.laptops.activate', $spec));

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertDatabaseHas('laptop_specs', ['id' => $spec->id, 'is_active' => true]);
    }

    public function test_activation_of_already_active_laptop_is_noop(): void
    {
        $admin = $this->admin();
        $spec = LaptopSpec::create([
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2, 'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.laptops.activate', $spec));

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertDatabaseHas('laptop_specs', ['id' => $spec->id, 'is_active' => true]);
    }

    public function test_regular_user_cannot_activate_laptop(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $spec = LaptopSpec::create([
            'brand' => 'HP', 'model' => 'Pavilion', 'price' => 9000000,
            'processor' => 'i5', 'ram_gb' => 8, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.8, 'is_active' => false,
        ]);

        $response = $this->actingAs($user)->patch(route('admin.laptops.activate', $spec));

        $response->assertStatus(403);
        $this->assertDatabaseHas('laptop_specs', ['id' => $spec->id, 'is_active' => false]);
    }

    public function test_duplicate_brand_model_pair_rejected_on_create(): void
    {
        $admin = $this->admin();
        LaptopSpec::create([
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2, 'is_active' => true,
        ]);

        $payload = [
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 13000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 1024,
            'graphics' => 'Integrated', 'weight_kg' => 1.3,
        ];

        $response = $this->actingAs($admin)
            ->from(route('admin.laptops.create'))
            ->post(route('admin.laptops.store'), $payload);

        $response->assertSessionHasErrors('model');
        // Data tidak berubah: hanya satu record Asus ZenBook tetap ada.
        $this->assertSame(1, LaptopSpec::where('brand', 'Asus')->where('model', 'ZenBook')->count());
    }

    public function test_update_keeps_same_brand_model_pair_for_own_record(): void
    {
        $admin = $this->admin();
        $spec = LaptopSpec::create([
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2, 'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.laptops.update', $spec), [
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12500000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2,
        ]);

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertDatabaseHas('laptop_specs', ['id' => $spec->id, 'price' => 12500000]);
    }

    public function test_update_to_duplicate_brand_model_pair_rejected(): void
    {
        $admin = $this->admin();
        LaptopSpec::create([
            'brand' => 'Lenovo', 'model' => 'ThinkPad', 'price' => 15000000,
            'processor' => 'i5', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.6, 'is_active' => true,
        ]);
        $spec = LaptopSpec::create([
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2, 'is_active' => true,
        ]);

        // Ubah Asus ZenBook menjadi Lenovo ThinkPad (sudah dipakai).
        $response = $this->actingAs($admin)
            ->from(route('admin.laptops.edit', $spec))
            ->put(route('admin.laptops.update', $spec), [
                'brand' => 'Lenovo', 'model' => 'ThinkPad', 'price' => 12000000,
                'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
                'graphics' => 'Integrated', 'weight_kg' => 1.2,
            ]);

        $response->assertSessionHasErrors('model');
        // Record tidak berubah.
        $this->assertDatabaseHas('laptop_specs', [
            'id' => $spec->id, 'brand' => 'Asus', 'model' => 'ZenBook',
        ]);
    }

    public function test_same_brand_model_pair_allowed_across_different_brand_case(): void
    {
        $admin = $this->admin();
        LaptopSpec::create([
            'brand' => 'Asus', 'model' => 'ZenBook', 'price' => 12000000,
            'processor' => 'i7', 'ram_gb' => 16, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.2, 'is_active' => true,
        ]);

        // Model yang sama dengan brand berbeda tidak dianggap duplikat.
        $response = $this->actingAs($admin)->post(route('admin.laptops.store'), [
            'brand' => 'Lenovo', 'model' => 'ZenBook', 'price' => 10000000,
            'processor' => 'i5', 'ram_gb' => 8, 'storage_gb' => 512,
            'graphics' => 'Integrated', 'weight_kg' => 1.5,
        ]);

        $response->assertRedirect(route('admin.laptops.index'));
        $this->assertSame(1, LaptopSpec::where('brand', 'Lenovo')->where('model', 'ZenBook')->count());
    }
}
