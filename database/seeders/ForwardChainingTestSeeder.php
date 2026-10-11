<?php

namespace Database\Seeders;

use App\Models\DiagnosticSession;
use App\Services\ForwardChainingService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ForwardChainingTestSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::table('diagnostic_sessions')->truncate();
        DB::table('recommendations')->truncate();

        $session = DiagnosticSession::create([
            'user_id' => 1,
            'input_facts' => [
                ['key' => 'budget', 'value' => 8000000],
                ['key' => 'usage', 'value' => 'gaming'],
                ['key' => 'ram_gb', 'value' => 8],
                ['key' => 'brand', 'value' => 'Asus'],
                ['key' => 'processor', 'value' => 'Intel Core i5'],
                ['key' => 'storage_gb', 'value' => 512],
                ['key' => 'graphics', 'value' => 'Integrated'],
            ],
            'status' => 'pending',
        ]);

        $service = new ForwardChainingService();
        $service->infer($session);
        $scores = $service->generateRecommendations($session);
        $service->saveRecommendations($session, $scores);

        $this->command->info("Test Forward Chaining berhasil!");
        $this->command->info("Session ID: {$session->id}");
        $this->command->info("Status: {$session->status}");
        $this->command->info("Inference Result: " . json_encode($session->inference_result));
        $this->command->info("Scores: " . json_encode($scores));
    }
}
