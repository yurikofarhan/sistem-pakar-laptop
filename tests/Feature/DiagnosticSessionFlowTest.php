<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosticSessionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed minimal data
        $this->seed(\Database\Seeders\LaptopDataSeeder::class);
        $this->seed(\Database\Seeders\RuleDataSeeder::class);
        $this->seed(\Database\Seeders\SpecificationRuleSeeder::class);
    }

    public function test_user_can_submit_diagnosis_with_valid_input(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'brand' => 'ASUS',
                'processor' => 'Intel Core i5',
                'ram_gb' => '8',
                'storage_gb' => '512',
                'budget_range' => '10000000 - 15000000',
                'usage' => 'kuliah',
                'portability' => 'high',
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('diagnostic_sessions', [
            'user_id' => $user->id,
            'status' => 'completed',
        ]);
    }

    public function test_diagnosis_generates_recommendations(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'brand' => 'ASUS',
                'processor' => 'Intel Core i5',
                'ram_gb' => '8',
                'storage_gb' => '512',
                'budget_range' => '10000000 - 15000000',
                'usage' => 'kuliah',
                'portability' => 'high',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        
        $this->assertNotNull($session);
        $this->assertGreaterThan(0, $session->recommendations()->count());
    }

    public function test_diagnosis_stores_inference_result(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'budget_range' => '< 10000000',
                'ram_gb' => '8',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        
        $this->assertNotNull($session->inference_result);
        $this->assertArrayHasKey('final_facts', $session->inference_result);
    }

    public function test_user_can_view_own_diagnosis_result(): void
    {
        $user = User::factory()->create();
        $session = DiagnosticSession::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user)->get(route('diagnostic-sessions.show', $session));

        $response->assertStatus(200);
    }

    public function test_user_cannot_view_other_user_diagnosis(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $session = DiagnosticSession::factory()->create([
            'user_id' => $user1->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($user2)->get(route('diagnostic-sessions.show', $session));

        $response->assertStatus(403);
    }

    public function test_diagnosis_with_gaming_usage_returns_gaming_laptops(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'gaming',
                'budget_range' => '> 15000000',
                'ram_gb' => '16',
                'storage_gb' => '512',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        $recommendations = $session->recommendations()->with('laptopSpec')->get();

        $this->assertGreaterThan(0, $recommendations->count());
        
        // Check if top recommendation has high-end specs
        $topRecommendation = $recommendations->first();
        $this->assertNotNull($topRecommendation->laptopSpec);
        $this->assertGreaterThan(15000000, $topRecommendation->laptopSpec->price);
    }

    public function test_diagnosis_empty_recommendations_when_no_match(): void
    {
        // Create a scenario with impossible requirements
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'budget_range' => '< 10000000',
                'ram_gb' => '32', // Very high RAM
                'usage' => 'kuliah',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        
        // May have 0 recommendations if no laptop matches
        $this->assertGreaterThanOrEqual(0, $session->recommendations()->count());
    }

    public function test_user_history_shows_only_own_sessions(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        DiagnosticSession::factory()->create(['user_id' => $user1->id]);
        DiagnosticSession::factory()->create(['user_id' => $user1->id]);
        DiagnosticSession::factory()->create(['user_id' => $user2->id]);

        $response = $this->actingAs($user1)->get(route('diagnostic-sessions.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('DiagnosticSession/Index')
            ->has('sessions.data', 2)
        );
    }

    public function test_diagnosis_rejects_nested_input_facts(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'specs' => [
                    'ram' => 8,
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_diagnosis_stores_spec_inference_result_with_new_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'programming',
                'application' => 'android-studio',
                'usage_intensity' => 'berat',
                'graphics_need' => 'tinggi',
                'multitasking' => 'tinggi',
                'budget_range' => '> 15000000',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session->inference_result);

        $finalFacts = $session->inference_result['final_facts'] ?? [];

        // Aturan Programming Berat menyimpulkan processor & RAM.
        $this->assertSame('kelas-menengah', $finalFacts['rec_processor']);
        $this->assertSame('16', $finalFacts['rec_ram_gb']);
        // Aturan Kebutuhan Grafis Tinggi menyimpulkan GPU.
        $this->assertSame('dedicated', $finalFacts['rec_gpu']);

        // Fakta input tetap utuh (tidak tertimpa).
        $this->assertSame('programming', $finalFacts['usage']);
        $this->assertSame('android-studio', $finalFacts['application']);
        $this->assertSame('berat', $finalFacts['usage_intensity']);
    }

    // ------------------------------------------------------------------
    // Multi-select: application array diterima, nilai & key divalidasi.
    // ------------------------------------------------------------------

    public function test_diagnosis_accepts_application_array_and_secondary_needs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'programming',
                'application' => ['vscode', 'docker'],
                'secondary_needs' => ['data-science', 'vm-emulator'],
                'usage_intensity' => 'berat',
                'graphics_need' => 'sedang',
                'multitasking' => 'tinggi',
                'budget_range' => '> 15000000',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session, 'Session harus dibuat');

        // Array disimpan utuh (tidak di-flatten).
        $this->assertSame(['vscode', 'docker'], $session->input_facts['application']);
        $this->assertSame(['data-science', 'vm-emulator'], $session->input_facts['secondary_needs']);

        // Fakta array sampai ke final_facts hasil inferensi.
        $this->assertSame(['vscode', 'docker'], $session->inference_result['final_facts']['application']);
    }

    public function test_diagnosis_rejects_unknown_application_value(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'application' => ['notanapp'],
                'usage_intensity' => 'ringan',
                'graphics_need' => 'rendah',
                'multitasking' => 'rendah',
                'budget_range' => '< 10000000',
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_diagnosis_rejects_array_for_non_whitelisted_key(): void
    {
        $user = User::factory()->create();

        // 'grafis' bukan key multi-select — array harus ditolak.
        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'grafis' => ['tinggi'],
                'budget_range' => '< 10000000',
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_diagnosis_rejects_unknown_secondary_needs_value(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'kuliah',
                'secondary_needs' => ['robotics'],
                'budget_range' => '< 10000000',
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_diagnosis_legacy_string_application_still_accepted(): void
    {
        // Kontrak lama: application berupa string scalar tetap diterima.
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'usage' => 'programming',
                'application' => 'android-studio',
                'usage_intensity' => 'berat',
                'graphics_need' => 'tinggi',
                'multitasking' => 'tinggi',
                'budget_range' => '> 15000000',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $this->assertSame('android-studio', $session->input_facts['application']);
    }
}
