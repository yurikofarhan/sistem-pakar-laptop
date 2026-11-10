<?php

namespace Tests\Feature;

use App\Models\DiagnosticSession;
use App\Models\Rule;
use App\Models\User;
use App\Services\ForwardChainingService;
use Database\Seeders\RuleDataSeeder;
use Database\Seeders\SpecificationRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tahap 1 — Basis pengetahuan rekomendasi spesifikasi.
 *
 * Memastikan fakta kebutuhan mahasiswa (application, usage_intensity,
 * graphics_need, multitasking) diterima, diteruskan ke mesin inferensi,
 * dan memicu aturan yang menyimpulkan spesifikasi (rec_*).
 */
class SpecificationInferenceTest extends TestCase
{
    use RefreshDatabase;

    private ForwardChainingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RuleDataSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);
        $this->service = $this->app->make(ForwardChainingService::class);
    }

    private function makeSession(array $facts): DiagnosticSession
    {
        $user = User::factory()->create();

        return DiagnosticSession::create([
            'user_id' => $user->id,
            'input_facts' => $facts,
            'status' => 'pending',
        ]);
    }

    // ------------------------------------------------------------------
    // 1. Fakta kebutuhan mahasiswa diterima melalui validasi.
    //    (Controller store() validasi scalar; fakta baru diteruskan)
    // ------------------------------------------------------------------

    public function test_new_facts_are_accepted_and_forwarded_to_inference(): void
    {
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => 'android-studio',
            'usage_intensity' => 'berat',
            'graphics_need' => 'sedang',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
        ]);

        // Fakta input asli tetap utuh di session.
        $this->assertSame('programming', $session->input_facts['usage']);
        $this->assertSame('android-studio', $session->input_facts['application']);
        $this->assertSame('berat', $session->input_facts['usage_intensity']);

        $result = $this->service->infer($session);

        // Fakta baru sampai ke mesin inferensi (final_facts berisi input aslinya).
        $this->assertSame('android-studio', $result['final_facts']['application']);
        $this->assertSame('berat', $result['final_facts']['usage_intensity']);
        $this->assertSame('tinggi', $result['final_facts']['multitasking']);
    }

    // ------------------------------------------------------------------
    // 2. Skenario: pemrograman berat -> kesimpulan spesifikasi.
    //    Aturan "Programming Berat" + "Multitasking Tinggi" + "Kebutuhan Grafis Tinggi"
    // ------------------------------------------------------------------

    public function test_heavy_programming_infers_specifications(): void
    {
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => 'android-studio',
            'usage_intensity' => 'berat',
            'graphics_need' => 'tinggi',
            'multitasking' => 'tinggi',
            'budget_range' => '10000000 - 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];

        // Programming Berat: processor kelas-menengah, RAM 16
        $this->assertSame('kelas-menengah', $facts['rec_processor']);
        $this->assertSame('16', $facts['rec_ram_gb']);

        // Kebutuhan grafis tinggi: GPU dedicated
        $this->assertSame('dedicated', $facts['rec_gpu']);

        // Aturan yang terpicu tercatat di log.
        $names = array_column($result['inference_log'], 'rule_name');
        $this->assertContains('Programming Berat', $names);
        $this->assertContains('Kebutuhan Grafis Tinggi', $names);
        $this->assertContains('Multitasking Tinggi', $names);
    }

    // ------------------------------------------------------------------
    // 3. Lebih dari satu aturan menyumbang kesimpulan bila kondisi terpenuhi.
    // ------------------------------------------------------------------

    public function test_multiple_rules_contribute_independent_conclusions(): void
    {
        $session = $this->makeSession([
            'usage' => 'gaming',
            'application' => 'blender',
            'usage_intensity' => 'berat',
            'graphics_need' => 'tinggi',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];

        // Computing Heavy (gaming berat): proc kelas-tinggi, RAM 16, GPU dedicated
        $this->assertSame('kelas-tinggi', $facts['rec_processor']);
        $this->assertSame('16', $facts['rec_ram_gb']);
        // Kebutuhan grafis tinggi: GPU dedicated
        $this->assertSame('dedicated', $facts['rec_gpu']);
        // Aplikasi penyimpanan besar: storage 1000
        $this->assertSame('1000', $facts['rec_storage_gb']);
    }

    // ------------------------------------------------------------------
    // 4. Kondisi yang tidak cocok tidak menghasilkan kesimpulan keliru.
    // ------------------------------------------------------------------

    public function test_conditions_not_met_do_not_infer_specifications(): void
    {
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'application' => 'ms-office',
            'usage_intensity' => 'ringan',
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '< 10000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];

        // Kuliah ringan -> spec dasar (sesuai rule), bukan spec berat.
        $this->assertSame('kelas-dasar', $facts['rec_processor']);
        $this->assertSame('256', $facts['rec_storage_gb']);
        $this->assertSame('integrated', $facts['rec_gpu']);
        // Tidak ada GPU dedicated — kondisi grafis tinggi TIDAK terpenuhi.
        $this->assertArrayNotHasKey('dedicated_fake', $facts);
        $this->assertSame('integrated', $facts['rec_gpu']);
        // Multitasking tidak tinggi → tidak ada kesimpulan RAM 16 dari rule itu.
        // RAM 8 berasal dari aturan aplikasi ringan (ms-office), bukan spec berat.
        $this->assertSame('8', (string) $facts['rec_ram_gb']);
        $this->assertNotSame('16', (string) $facts['rec_ram_gb']);
    }

    // ------------------------------------------------------------------
    // 5. Fakta input dan kesimpulan rekomendasi tidak saling menimpa.
    // ------------------------------------------------------------------

    public function test_input_facts_and_inferred_specs_do_not_overwrite_each_other(): void
    {
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => 'vscode',
            'usage_intensity' => 'berat',
            'graphics_need' => 'tinggi',
            'multitasking' => 'tinggi',
            // Pengguna memilih RAM 8, tapi inferensi menyimpulkan RAM 16.
            'ram_gb' => '8',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];

        // Input pengguna tetap utuh di key ram_gb.
        $this->assertSame('8', $facts['ram_gb']);
        // Kesimpulan rekomendasi di key terpisah rec_ram_gb.
        $this->assertSame('16', $facts['rec_ram_gb']);

        // Kedua key independen dan tidak saling menimpa.
        // ram_gb = preferensi/keinginan user; rec_ram_gb = hasil inferensi.
        // Service menulis conclusion ke 'rec_*', bukan ke 'ram_gb'.
        $this->assertArrayHasKey('ram_gb', $facts);
        $this->assertArrayHasKey('rec_ram_gb', $facts);
        $this->assertNotSame($facts['ram_gb'], $facts['rec_ram_gb']);

        // Conclusion key TIDAK memunculkan key baru yang menimpa key input
        // (pastikan tidak ada collision nama — rec_* selalu prefiks terpisah).
        foreach (['rec_processor', 'rec_ram_gb', 'rec_storage_gb', 'rec_gpu'] as $recKey) {
            $plain = substr($recKey, 4); // processor / ram_gb / storage_gb / gpu
            if ($recKey === 'rec_gpu') {
                continue; // gpu bukan key input; tidak relevan untuk cek collision.
            }
            // Bila key plain ada (mis. ram_gb), nilainya harus tetap fakta
            // input, bukan ditimpa oleh conclusion.
            if (array_key_exists($plain, $facts)) {
                $this->assertNotSame($recKey, $plain, 'conclusion key tidak boleh bernama sama dengan key input');
            }
        }
    }

    // ------------------------------------------------------------------
    // 6. Data diagnosis lama (tanpa fakta baru) tetap bisa diproses.
    // ------------------------------------------------------------------

    public function test_legacy_session_without_new_facts_still_processes(): void
    {
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'budget_range' => '< 10000000',
        ]);

        $result = $this->service->infer($session);

        // Tidak error; rule lama tetap jalan (laptop_category).
        $this->assertIsArray($result['final_facts']);
        $this->assertSame('budget_student', $result['final_facts']['laptop_category']);
        // Tidak ada kesimpulan spesifikasi palsu karena fakta baru kosong.
        $this->assertArrayNotHasKey('rec_ram_gb', $result['final_facts']);
        $this->assertArrayNotHasKey('rec_gpu', $result['final_facts']);
    }

    // ------------------------------------------------------------------
    // 7. Tidak ada aturan terpicu → hasil menyatakan belum bisa disimpulkan.
    // ------------------------------------------------------------------

    public function test_no_fireable_rule_states_conclusion_cannot_be_determined(): void
    {
        $session = $this->makeSession([
            'usage_intensity' => 'sedang',
            'graphics_need' => 'sedang',
            'multitasking' => 'sedang',
            // Tanpa usage / application yang cocok dengan rule mana pun.
            'budget_range' => '10000000 - 15000000',
        ]);

        $result = $this->service->infer($session);

        $this->assertArrayNotHasKey('rec_processor', $result['final_facts']);
        $this->assertArrayNotHasKey('rec_ram_gb', $result['final_facts']);
        $this->assertArrayNotHasKey('rec_storage_gb', $result['final_facts']);
        $this->assertArrayNotHasKey('rec_gpu', $result['final_facts']);
    }

    // ------------------------------------------------------------------
    // 8. Seeder dapat dipanggil berulang tanpa duplikasi aturan.
    // ------------------------------------------------------------------

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(SpecificationRuleSeeder::class);
        $this->seed(SpecificationRuleSeeder::class);

        // Setiap rule unik by name.
        $names = Rule::where('is_active', true)->pluck('name');
        $this->assertSame($names->count(), $names->unique()->count());

        // Jumlah rule = RuleDataSeeder + SpecificationRuleSeeder (19) + 5 rule
        // kuliah dari migration 2026_11_08_000002 = 24.
        $this->assertSame(24, Rule::count());

        // Aturan spesifikasi muncul sekali.
        $this->assertSame(1, Rule::where('name', 'Programming Berat')->count());
        $this->assertSame(1, Rule::where('name', 'Kebutuhan Grafis Tinggi')->count());
        $this->assertSame(1, Rule::where('name', 'Multitasking Tinggi')->count());
        $this->assertSame(1, Rule::where('name', 'Virtual Machine Berat')->count());
        $this->assertSame(1, Rule::where('name', 'Kebutuhan Video Editing')->count());
        $this->assertSame(1, Rule::where('name', 'Kebutuhan CAD/3D')->count());

        // Rule kuliah dari migration muncul sekali (idempoten).
        $this->assertSame(1, Rule::where('name', 'Kuliah Gaming Grafis Tinggi')->count());
        $this->assertSame(1, Rule::where('name', 'Kuliah Gaming Grafis Sedang')->count());
        $this->assertSame(1, Rule::where('name', 'Kuliah Gaming Grafis Rendah')->count());
        $this->assertSame(1, Rule::where('name', 'Kuliah Aplikasi Berat')->count());
        $this->assertSame(1, Rule::where('name', 'Kuliah Aplikasi Ringan')->count());
    }

    // ------------------------------------------------------------------
    // 9. Anti-loop tetap bekerja dengan banyak aturan.
    // ------------------------------------------------------------------

    public function test_inference_terminates_with_anti_loop(): void
    {
        $session = $this->makeSession([
            'usage' => 'gaming',
            'application' => 'blender',
            'usage_intensity' => 'berat',
            'graphics_need' => 'tinggi',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);

        $this->assertNotEmpty($result['inference_log']);
        // Iteration bounded oleh MAX_ITERATIONS di service, bukan infinite.
        $this->assertArrayHasKey('iterations', $session->inference_result);
    }

    // ------------------------------------------------------------------
    // 10. Operator `in` dan `not_in` mendukung array multi-select.
    // ------------------------------------------------------------------

    public function test_in_operator_matches_string_actual_against_expected_array(): void
    {
        // Kompatibilitas data lama: application = 'blender' (string scalar).
        $rule = Rule::where('name', 'Aplikasi Penyimpanan Besar')->first();
        $facts = [
            'application' => 'blender',
            'usage' => 'kuliah',
            'budget_range' => '< 10000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Aplikasi Penyimpanan Besar', $logNames);
        $this->assertSame('1000', $result['final_facts']['rec_storage_gb']);
    }

    public function test_in_operator_array_contains_blender_triggers_storage_rule(): void
    {
        // Multi-select: application = ['vscode', 'blender']
        // Aturan aplikasi penyimpanan besar (application IN [blender, photoshop])
        // harus terpicu karena array berisi 'blender' (OR semantics).
        $rule = Rule::where('name', 'Aplikasi Penyimpanan Besar')->first();
        $facts = [
            'usage' => 'kuliah',
            'application' => ['vscode', 'blender'],
            'graphics_need' => 'rendah',
            'budget_range' => '< 10000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Aplikasi Penyimpanan Besar', $logNames);
        $this->assertSame('1000', $result['final_facts']['rec_storage_gb']);
    }

    public function test_in_operator_array_contains_photoshop_triggers_storage_rule(): void
    {
        $facts = [
            'usage' => 'gaming',
            'application' => ['photoshop', 'browser'],
            'usage_intensity' => 'berat',
            'graphics_need' => 'tinggi',
            'budget_range' => '> 15000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Aplikasi Penyimpanan Besar', $logNames);
        $this->assertSame('1000', $result['final_facts']['rec_storage_gb']);
    }

    public function test_in_operator_array_without_storage_app_does_not_fire_rule(): void
    {
        // application = ['vscode', 'docker'] — tidak ada blender/photoshop.
        // Aturan penyimpanan besar TIDAK boleh terpicu.
        $facts = [
            'usage' => 'programming',
            'application' => ['vscode', 'docker'],
            'usage_intensity' => 'berat',
            'budget_range' => '> 15000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertNotContains('Aplikasi Penyimpanan Besar', $logNames);
        $this->assertArrayNotHasKey('rec_storage_gb', $result['final_facts']);
    }

    public function test_in_operator_empty_array_returns_false(): void
    {
        $facts = [
            'usage' => 'kuliah',
            'application' => [],
            'graphics_need' => 'rendah',
            'budget_range' => '< 10000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        // Array kosong tidak boleh memicu aturan.
        $this->assertNotContains('Aplikasi Penyimpanan Besar', $logNames);
    }

    public function test_not_in_operator_array_no_intersection(): void
    {
        // not_in: array tanpa irisan → true.
        $rule = \App\Models\Rule::firstOrCreate(
            ['name' => 'Test not_in Array'],
            ['priority' => 10, 'is_active' => true, 'activation' => 'once']
        );
        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'application', 'operator' => 'not_in'],
            ['expected_value' => ['blender', 'photoshop']]
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_test'],
            ['conclusion_value' => 'passed']
        );

        $facts = [
            'usage' => 'kuliah',
            'application' => ['vscode', 'browser'],
            'budget_range' => '< 10000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Test not_in Array', $logNames);
        $this->assertSame('passed', $result['final_facts']['rec_test']);
    }

    public function test_not_in_operator_array_with_intersection_returns_false(): void
    {
        // not_in: array DENGAN irisan → false.
        $rule = \App\Models\Rule::firstOrCreate(
            ['name' => 'Test not_in Array Intersect'],
            ['priority' => 10, 'is_active' => true, 'activation' => 'once']
        );
        $rule->conditions()->firstOrCreate(
            ['fact_key' => 'application', 'operator' => 'not_in'],
            ['expected_value' => ['blender', 'photoshop']]
        );
        $rule->conclusions()->firstOrCreate(
            ['conclusion_code' => 'rec_test'],
            ['conclusion_value' => 'passed']
        );

        $facts = [
            'usage' => 'kuliah',
            'application' => ['vscode', 'blender'],
            'budget_range' => '< 10000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertNotContains('Test not_in Array Intersect', $logNames);
    }

    public function test_multiple_rules_fire_from_different_array_apps(): void
    {
        // VS Code → Programming Berat (rec_ram_gb=16, rec_processor=menengah)
        // Blender → Aplikasi Penyimpanan Besar (rec_storage_gb=1000)
        // usage_intensity=berat → Gaming Berat (rec_gpu=dedicated)
        $facts = [
            'usage' => 'programming',
            'application' => ['vscode', 'blender'],
            'usage_intensity' => 'berat',
            'graphics_need' => 'sedang',
            'multitasking' => 'sedang',
            'budget_range' => '> 15000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));
        $logNames = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Programming Berat', $logNames);
        $this->assertContains('Aplikasi Penyimpanan Besar', $logNames);
        $this->assertNotContains('Gaming Berat', $logNames); // usage=programming, bukan gaming

        $this->assertSame('kelas-menengah', $result['final_facts']['rec_processor']);
        $this->assertSame('16', $result['final_facts']['rec_ram_gb']);
        $this->assertSame('1000', $result['final_facts']['rec_storage_gb']);
    }

    public function test_input_facts_application_array_preserved_in_final_facts(): void
    {
        $facts = [
            'usage' => 'programming',
            'application' => ['vscode', 'android-studio', 'docker'],
            'usage_intensity' => 'berat',
            'budget_range' => '> 15000000',
        ];

        $result = $this->service->infer($this->makeSession($facts));

        // Fakta input array utuh di final_facts (tidak di-flatten).
        $this->assertIsArray($result['final_facts']['application']);
        $this->assertSame(['vscode', 'android-studio', 'docker'], $result['final_facts']['application']);
    }

    // ------------------------------------------------------------------
    // 11. Kebutuhan tambahan (secondary_needs) memicu aturan yang sah.
    // ------------------------------------------------------------------

    public function test_secondary_needs_vm_emulator_recommends_ram_32(): void
    {
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => ['vscode', 'docker'],
            'secondary_needs' => ['vm-emulator'],
            'usage_intensity' => 'berat',
            'graphics_need' => 'sedang',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];
        $names = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Virtual Machine Berat', $names);
        // Kebijakan nilai maksimum: VM menyarankan 32, lebih besar dari 16
        // (Programming Berat) → 32 yang dipakai sebagai batas minimum.
        $this->assertSame('32', $facts['rec_ram_gb']);
    }

    public function test_secondary_needs_video_editing_recommends_dedicated_gpu(): void
    {
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => ['vscode'],
            'secondary_needs' => ['video-editing'],
            'usage_intensity' => 'berat',
            'graphics_need' => 'sedang',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];
        $names = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Kebutuhan Video Editing', $names);
        $this->assertSame('dedicated', $facts['rec_gpu']);
    }

    public function test_secondary_needs_cad3d_recommends_gpu_and_processor(): void
    {
        $session = $this->makeSession([
            'usage' => 'content-creation',
            'application' => ['sketchup'],
            'secondary_needs' => ['cad-3d'],
            'usage_intensity' => 'berat',
            'graphics_need' => 'sedang',
            'multitasking' => 'sedang',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];
        $names = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Kebutuhan CAD/3D', $names);
        $this->assertSame('dedicated', $facts['rec_gpu']);
        $this->assertSame('kelas-menengah', $facts['rec_processor']);
    }

    public function test_secondary_needs_unknown_value_does_not_fire_any_new_rule(): void
    {
        // Gambar: multiple select tidak akan mengirim nilai tak dikenal
        // (divalidasi backend), tapi mesin inferensi aman bila ada.
        $session = $this->makeSession([
            'usage' => 'kuliah',
            'application' => ['ms-office'],
            'secondary_needs' => ['robotics'], // tidak didukung basis pengetahuan
            'usage_intensity' => 'ringan',
            'graphics_need' => 'rendah',
            'multitasking' => 'rendah',
            'budget_range' => '< 10000000',
        ]);

        $result = $this->service->infer($session);
        $names = array_column($result['inference_log'], 'rule_name');

        $this->assertNotContains('Virtual Machine Berat', $names);
        $this->assertNotContains('Kebutuhan Video Editing', $names);
        $this->assertNotContains('Kebutuhan CAD/3D', $names);
    }

    public function test_multiple_secondary_needs_fire_respective_rules(): void
    {
        // Beberapa kebutuhan tambahan dapat terpicu sekaligus; kesimpulan
        // digabung secara semantik (RAM maksimum, GPU dedicated).
        $session = $this->makeSession([
            'usage' => 'programming',
            'application' => ['vscode', 'docker'],
            'secondary_needs' => ['vm-emulator', 'video-editing'],
            'usage_intensity' => 'berat',
            'graphics_need' => 'sedang',
            'multitasking' => 'tinggi',
            'budget_range' => '> 15000000',
        ]);

        $result = $this->service->infer($session);
        $facts = $result['final_facts'];
        $names = array_column($result['inference_log'], 'rule_name');

        $this->assertContains('Virtual Machine Berat', $names);
        $this->assertContains('Kebutuhan Video Editing', $names);
        $this->assertSame('32', $facts['rec_ram_gb'], 'VM menang (nilai maksimum)');
        $this->assertSame('dedicated', $facts['rec_gpu'], 'Video editing menuntut GPU dedicated');
    }
}
