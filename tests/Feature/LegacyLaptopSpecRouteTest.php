<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegacyLaptopSpecRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_laptop_specs_route_returns_404_for_guest(): void
    {
        // Route resource `laptop-specs` dihapus dari routes/web.php karena
        // merender halaman LaptopSpec/Index yang tidak pernah dibuat.
        $this->get('/laptop-specs')->assertNotFound();
    }

    public function test_removed_laptop_specs_route_returns_404_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/laptop-specs')->assertNotFound();
    }

    public function test_admin_laptop_resource_routes_still_work(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.laptops.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.laptops.create'))->assertOk();
    }
}
