<?php

namespace App\Http\Controllers;

use App\Models\DiagnosticSession;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\RuleCondition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiagnosticController extends Controller
{
    /**
     * Display a listing of diagnostic sessions.
     */
    public function index(Request $request)
    {
        $query = DiagnosticSession::with(['user', 'recommendations.laptopSpec']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return inertia('Diagnostic/Index', [
            'sessions' => $query->orderBy('created_at', 'desc')->paginate(15),
        ]);
    }

    /**
     * Store a newly created diagnostic session.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'input_facts' => 'required|array',
            'input_facts.*.key' => 'required|string',
            'input_facts.*.value' => 'required',
        ]);

        $session = DiagnosticSession::create([
            'user_id' => $request->user()->id,
            'input_facts' => $validated['input_facts'],
            'status' => 'pending',
        ]);

        $this->runInference($session);

        return redirect()->route('diagnostic.show', $session);
    }

    /**
     * Display the specified diagnostic session.
     */
    public function show(string $id)
    {
        $session = DiagnosticSession::with(['user', 'recommendations.laptopSpec'])->findOrFail($id);

        return inertia('Diagnostic/Show', [
            'session' => $session,
        ]);
    }

    /**
     * Run inference engine for a diagnostic session.
     */
    private function runInference(DiagnosticSession $session)
    {
        $rules = Rule::where('is_active', true)
            ->orderBy('priority', 'asc')
            ->get()
            ->load('conditions', 'conclusions');

        $inputFacts = collect($session->input_facts)->keyBy('key')->map(fn ($item) => $item['value']);
        $matchedRules = [];
        $score = 0;
        $totalRules = $rules->count();

        foreach ($rules as $rule) {
            $conditionMet = $this->checkRuleConditions($rule->conditions, $inputFacts);

            if ($conditionMet) {
                $matchedRules[] = $rule;
                $score += $rule->priority;
            }
        }

        $session->inference_result = [
            'matched_rules' => collect($matchedRules)->map(fn ($rule) => [
                'id' => $rule->id,
                'name' => $rule->name,
                'priority' => $rule->priority,
            ]),
            'total_matched' => count($matchedRules),
            'total_rules' => $totalRules,
        ];
        $session->score = $score;
        $session->status = 'completed';
        $session->save();

        if (count($matchedRules) > 0) {
            $this->generateRecommendations($session, $matchedRules);
        }
    }

    /**
     * Check if rule conditions are met.
     */
    private function checkRuleConditions($conditions, $inputFacts)
    {
        foreach ($conditions as $condition) {
            $inputValue = $inputFacts->get($condition->fact_key);
            $expectedValue = $condition->expected_value;

            if (!$this->compareValues($inputValue, $condition->operator, $expectedValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compare value with operator.
     */
    private function compareValues($actual, $operator, $expected)
    {
        return match ($operator) {
            'equals' => $actual == $expected,
            'not_equals' => $actual != $expected,
            'greater_than' => $actual > $expected,
            'greater_or_equal' => $actual >= $expected,
            'less_than' => $actual < $expected,
            'less_or_equal' => $actual <= $expected,
            'in' => is_array($expected) ? in_array($actual, $expected) : false,
            'not_in' => is_array($expected) ? !in_array($actual, $expected) : true,
            default => false,
        };
    }

    /**
     * Generate recommendations based on matched rules.
     */
    private function generateRecommendations(DiagnosticSession $session, $matchedRules)
    {
        $laptopSpecs = \App\Models\LaptopSpec::where('is_active', true)->get();
        $recommendations = [];

        foreach ($laptopSpecs as $spec) {
            $score = $this->calculateSpecScore($spec, $matchedRules);
            if ($score > 0) {
                $recommendations[] = [
                    'laptop_spec_id' => $spec->id,
                    'rank' => 0,
                    'match_score' => $score,
                    'match_reason' => $this->generateMatchReason($spec, $matchedRules),
                ];
            }
        }

        usort($recommendations, fn ($a, $b) => $b['match_score'] <=> $a['match_score']);

        foreach ($recommendations as $index => $rec) {
            $rec['rank'] = $index + 1;
            Recommendation::create($rec + ['diagnostic_session_id' => $session->id]);
        }

        if (count($recommendations) > 0) {
            $session->laptop_spec_id = $recommendations[0]['laptop_spec_id'];
            $session->save();
        }
    }

    /**
     * Calculate score for a laptop spec based on matched rules.
     */
    private function calculateSpecScore($spec, $matchedRules)
    {
        $score = 0;
        foreach ($matchedRules as $rule) {
            foreach ($rule->conclusions as $conclusion) {
                $conclusionValue = $conclusion->conclusion_value;
                if (isset($conclusionValue['field']) && isset($conclusionValue['min_value'])) {
                    $specValue = $spec->{$conclusionValue['field']};
                    if ($specValue >= $conclusionValue['min_value']) {
                        $score += $rule->priority;
                    }
                }
            }
        }
        return $score;
    }

    /**
     * Generate match reason for a recommendation.
     */
    private function generateMatchReason($spec, $matchedRules)
    {
        $reasons = [];
        foreach ($matchedRules as $rule) {
            foreach ($rule->conclusions as $conclusion) {
                $conclusionValue = $conclusion->conclusion_value;
                if (isset($conclusionValue['field']) && isset($conclusionValue['min_value'])) {
                    $specValue = $spec->{$conclusionValue['field']};
                    if ($specValue >= $conclusionValue['min_value']) {
                        $reasons[] = $rule->name;
                        break;
                    }
                }
            }
        }
        return implode(', ', array_unique($reasons));
    }
}
