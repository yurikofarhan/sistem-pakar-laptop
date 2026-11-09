<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_activity_data(): void
    {
        $admin = User::factory()->admin()->create();

        // Create sessions for testing
        DiagnosticSession::factory()->count(5)->create([
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard/Index')
            ->has('activity', 7)
            ->where('activity.0', fn ($day) => isset($day['date'], $day['label'], $day['count']))
        );
    }
}
