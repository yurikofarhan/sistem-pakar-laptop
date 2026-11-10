<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiagnosticSession;
use App\Models\Rule;
use App\Services\ForwardChainingService;
use Illuminate\Http\Request;

/**
 * Simulasi Forward Chaining memakai service yang sudah ada
 * (tidak ada inference engine baru).
 */
class SimulationController extends Controller
{
    public function index()
    {
        $rules = Rule::with(['conditions', 'conclusions'])
            ->orderByDesc('priority')
            ->get(['id', 'name', 'priority', 'is_active']);

        $factKeys = $rules->flatMap(fn ($rule) => $rule->conditions->pluck('fact_key'))
            ->unique()
            ->sort()
            ->values();

        return inertia('Admin/Simulation/Index', [
            'rules' => $rules,
            'factKeys' => $factKeys,
        ]);
    }

    public function run(Request $request, ForwardChainingService $service)
    {
        $validated = $request->validate([
            'facts' => 'required|array',
            'facts.*' => 'nullable',
        ]);

        $facts = array_filter(
            $validated['facts'],
            fn ($value) => $value !== null && $value !== '' && $value !== [],
        );

        $session = new DiagnosticSession([
            'user_id' => $request->user()->id,
            'input_facts' => $facts,
        ]);
        $session->save(); // InferService membutuhkan session tersimpan.
        $result = $service->infer($session);
        $requirements = $service->buildInferenceRequirements($result['final_facts'] ?? []);

        return response()->json([
            'input_facts' => $facts,
            'inference_log' => $result['inference_log'] ?? [],
            'final_facts' => $result['final_facts'] ?? [],
            'fired_rules' => $service->firedRuleNames($facts),
            'requirements' => $requirements['requirements'],
            'limitations' => $requirements['limitations'],
        ]);
    }
}
