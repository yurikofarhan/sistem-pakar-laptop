<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\User;
use App\Services\ForwardChainingService;
use Database\Seeders\LaptopDataSeeder;
use Database\Seeders\RuleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiagnosticResultDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LaptopDataSeeder::class);
        $this->seed(RuleDataSeeder::class);
    }

    public function test_show_result_contains_laptop_specs_with_camel_case_relation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
            'input_facts' => [
                'brand' => 'ASUS',
                'processor' => 'Intel Core i5',
                'ram_gb' => '8',
                'storage_gb' => '512',
                'budget_range' => '10000000 - 15000000',
                'usage' => 'kuliah',
                'usage_intensity' => 'ringan',
                'portability' => 'high',
            ],
        ]);

        $session = DiagnosticSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $this->assertGreaterThan(0, $session->recommendations()->count());
        $this->assertNotEmpty($session->inference_result['internal_provenance']['facts'] ?? []);

        $response = $this->actingAs($user)->get(route('diagnostic-sessions.show', $session));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('DiagnosticSession/Show')
            ->has('recommendations', 3)
            ->has('recommendations.0.laptopSpec')
            // Semua kandidat 10-15jt memenuhi persyaratan -> satu kelompok
            // `sesuai`, diurutkan harga termurah dulu (bukan skor).
            ->where('recommendations.0.laptopSpec.model', 'Swift 3 SF314')
            ->where('recommendations.0.match_details.status', 'sesuai')
            // Diagnosis baru tidak membawa skor persentase.
            ->where('recommendations.0.match_score', null)
            ->has('forwardChainingExplanations')
        );

        $recommendations = $response->viewData('page')['props']['recommendations'] ?? null;
        $this->assertNotEmpty($recommendations);

        foreach ($recommendations as $rec) {
            // Relasi camelCase untuk Vue.
            $this->assertArrayHasKey('laptopSpec', $rec, 'Relasi laptopSpec hilang di props Inertia');
            $this->assertNotNull($rec['laptopSpec']);

            $spec = $rec['laptopSpec'];
            foreach (['brand', 'model', 'price', 'processor', 'ram_gb', 'storage_gb', 'weight_kg'] as $field) {
                $this->assertArrayHasKey($field, $spec, "Field {$field} hilang dari laptopSpec");
                $this->assertNotNull($spec[$field], "Field {$field} null untuk laptop ID {$spec['id']}");
                $this->assertNotSame('', $spec[$field], "Field {$field} kosong untuk laptop ID {$spec['id']}");
            }

            // Harga harus numerik valid, bukan 0.
            $this->assertGreaterThan(0, (float) $spec['price']);

            // laptop_spec_id harus mengacu ke laptop valid.
            $this->assertDatabaseHas('laptop_specs', ['id' => $rec['laptop_spec_id']]);
            $this->assertSame((int) $rec['laptop_spec_id'], (int) $spec['id']);
        }
    }

    public function test_grouping_and_ranking_are_stable_without_scores(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(ForwardChainingService::class);

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => [
                'brand' => 'ASUS',
                'processor' => 'Intel Core i5',
                'ram_gb' => '8',
                'storage_gb' => '512',
                'budget_range' => '10000000 - 15000000',
                'usage' => 'kuliah',
                'portability' => 'high',
            ],
            'status' => 'pending',
        ]);

        $service->infer($session);
        $rows = $service->generateRecommendations($session);

        // Tidak ada lagi field skor; urutan = harga ASC dalam kelompok.
        $prev = null;
        foreach ($rows as $id => $row) {
            $this->assertArrayNotHasKey('score', $row);
            $spec = LaptopSpec::find($id);
            if ($prev !== null && $prev['status'] === $row['status']) {
                $this->assertGreaterThanOrEqual(
                    (float) $prev['spec']->price,
                    (float) $spec->price,
                    'Dalam kelompok yang sama urutannya harga ASC'
                );
            }
            $prev = ['status' => $row['status'], 'spec' => $spec];
        }

        foreach ($rows as $row) {
            $this->assertSame('sesuai', $row['status']);
            $this->assertEmpty($row['unmet']);
        }

        $service->saveRecommendations($session, $rows);

        // Rank DB mengikuti urutan kelompok, dan match_score tersimpan NULL.
        $stored = $session->recommendations()->orderBy('rank')->get();
        $this->assertCount(count($rows), $stored);

        $prevPrice = null;
        $expectedRank = 1;
        foreach ($stored as $rec) {
            $this->assertNotNull($rec->laptopSpec, "Rekomendasi rank {$rec->rank} tidak mengacu laptop valid");
            $this->assertSame($expectedRank++, $rec->rank);
            $this->assertNull($rec->match_score);
            $this->assertSame('sesuai', $rec->match_details['status']);
            if ($prevPrice !== null) {
                $this->assertGreaterThanOrEqual($prevPrice, (float) $rec->laptopSpec->price);
            }
            $prevPrice = (float) $rec->laptopSpec->price;
        }
    }

    public function test_budget_is_hard_constraint_for_low_budget(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(ForwardChainingService::class);

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => [
                'usage' => 'kuliah',
                'budget_range' => '< 10000000',
                'ram_gb' => '8',
            ],
            'status' => 'pending',
        ]);

        $service->infer($session);
        $rows = $service->generateRecommendations($session);

        $this->assertNotEmpty($rows, 'Seharusnya ada laptop di bawah Rp10.000.000');

        foreach ($rows as $data) {
            $spec = LaptopSpec::find($data['laptop_spec_id']);
            $this->assertNotNull($spec);
            $this->assertLessThan(
                10000000,
                (float) $spec->price,
                "Laptop {$spec->brand} {$spec->model} (Rp{$spec->price}) lolos padahal di atas anggaran < Rp10.000.000"
            );
        }
    }

    public function test_budget_hard_constraint_for_mid_range(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(ForwardChainingService::class);

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => [
                'usage' => 'kuliah',
                'budget_range' => '10000000 - 15000000',
                'ram_gb' => '8',
            ],
            'status' => 'pending',
        ]);

        $service->infer($session);
        $rows = $service->generateRecommendations($session);

        $this->assertNotEmpty($rows);

        foreach ($rows as $data) {
            $spec = LaptopSpec::find($data['laptop_spec_id']);
            $price = (float) $spec->price;
            $this->assertGreaterThanOrEqual(10000000, $price, "Laptop {$spec->model} di bawah rentang");
            $this->assertLessThanOrEqual(15000000, $price, "Laptop {$spec->model} (Rp{$price}) di atas rentang 10-15jt");
        }
    }

    public function test_budget_operator_variants_are_parsed_consistently(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(ForwardChainingService::class);

        // Varian "<= 10000000" harus berperilaku sebagai batas atas inklusif.
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '<= 10000000'],
            'status' => 'pending',
        ]);
        $service->infer($session);
        $rows = $service->generateRecommendations($session);
        $this->assertNotEmpty($rows);
        foreach ($rows as $data) {
            $this->assertLessThanOrEqual(10000000, (float) LaptopSpec::find($data['laptop_spec_id'])->price);
        }

        // Varian "> 15000000" hanya meloloskan laptop di atas 15jt.
        $session2 = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'gaming', 'budget_range' => '> 15000000'],
            'status' => 'pending',
        ]);
        $service->infer($session2);
        $rows2 = $service->generateRecommendations($session2);
        $this->assertNotEmpty($rows2);
        foreach ($rows2 as $data) {
            $this->assertGreaterThan(15000000, (float) LaptopSpec::find($data['laptop_spec_id'])->price);
        }
    }

    public function test_compromise_status_and_unmet_reasons_for_unreachable_requirements(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(ForwardChainingService::class);

        // RAM 64 GB tidak dimiliki laptop mana pun di bawah 10jt -> semua
        // kandidat dalam anggaran menjadi `alternatif` (bukan skor rendah).
        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => [
                'usage' => 'kuliah',
                'budget_range' => '< 10000000',
                'ram_gb' => '64',
            ],
            'status' => 'pending',
        ]);

        $service->infer($session);
        $rows = $service->generateRecommendations($session);

        $this->assertNotEmpty($rows);
        foreach ($rows as $data) {
            $this->assertLessThan(10000000, (float) LaptopSpec::find($data['laptop_spec_id'])->price);
            $this->assertSame('alternatif', $data['status']);
            $this->assertFalse($data['details']['full_match']);
            $unmetText = implode(' ', $data['unmet']);
            $this->assertStringContainsString('di bawah minimum 64 GB', $unmetText);
        }

        $service->saveRecommendations($session, $rows);

        // Halaman: tidak ada persentase, flag kompromi aktif.
        $response = $this->actingAs($user)->get(route('diagnostic-sessions.show', $session));
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('DiagnosticSession/Show')
            ->where('isCompromise', true)
            ->where('hasFullMatch', false)
            ->where('recommendations.0.match_score', null)
            ->where('recommendations.0.match_details.status', 'alternatif')
        );
    }

    /**
     * Halaman hasil mengelompokkan kandidat berdasarkan struktur
     * requirements hasil evaluasi aturan (bukan label lepas).
     */
    public function test_show_serializes_structured_requirements_for_ui_grouping(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('diagnostic-sessions.store'), [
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

        $session = DiagnosticSession::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->get(route('diagnostic-sessions.show', $session))
            ->assertInertia(function ($page) {
                $rec = $page->toArray()['props']['recommendations'][0];
                $details = $rec['match_details'];

                $this->assertSame('sesuai', $details['status']);
                $this->assertIsArray($details['requirements']);
                $this->assertNotEmpty($details['requirements'], 'Kandidat harus membawa daftar requirements terstruktur');

                foreach ($details['requirements'] as $req) {
                    foreach (['key', 'label', 'required', 'actual', 'passed', 'source_label', 'reason'] as $field) {
                        $this->assertArrayHasKey($field, $req, "Field {$field} hilang dari requirement entry");
                    }
                    $this->assertIsBool($req['passed']);
                }

                $this->assertIsArray($details['met']);
                $this->assertIsArray($details['unmet']);
                $this->assertEmpty($details['unmet']);
                $this->assertIsArray($details['fired_rules']);
                $this->assertNotEmpty($details['fired_rules'], 'Aturan kuliah harus tercatat sebagai fired_rules');
            });
    }

    public function test_empty_state_when_no_laptop_within_budget(): void
    {
        $user = User::factory()->create();
        $service = $this->app->make(ForwardChainingService::class);

        $session = DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => ['usage' => 'kuliah', 'budget_range' => '1 - 1000'],
            'status' => 'pending',
        ]);
        $service->infer($session);
        $this->assertSame([], $service->generateRecommendations($session));

        $session->status = 'completed';
        $session->save();

        $response = $this->actingAs($user)->get(route('diagnostic-sessions.show', $session));
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('DiagnosticSession/Show')
            ->has('recommendations', 0)
            ->where('isCompromise', false)
            ->where('hasFullMatch', false)
        );

        $this->assertSame(0, DB::table('recommendations')->where('diagnostic_session_id', $session->id)->count());
    }
}
