<?php

namespace App\Http\Controllers;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Display admin dashboard.
     *
     * Otorisasi ditangani middleware `admin` (EnsureAdmin) di routes/admin.php.
     */
    public function index()
    {
        $stats = [
            'laptops' => LaptopSpec::where('is_active', true)->count(),
            'active_rules' => Rule::where('is_active', true)->count(),
            'total_sessions' => DiagnosticSession::count(),
            'completed_sessions' => DiagnosticSession::where('status', 'completed')->count(),
            'users_count' => User::count(),
        ];

        // Aktivitas diagnosis 7 hari terakhir (dihitung di PHP agar portabel
        // antara PostgreSQL dan SQLite).
        $start = Carbon::today()->subDays(6);
        $sessions = DiagnosticSession::where('created_at', '>=', $start)
            ->get(['id', 'created_at']);

        $activity = collect(range(0, 6))->map(function (int $offset) use ($start, $sessions) {
            $date = $start->copy()->addDays($offset);

            return [
                'date' => $date->toDateString(),
                'label' => $date->locale('id')->isoFormat('ddd'),
                'count' => $sessions->filter(
                    fn ($session) => $session->created_at->toDateString() === $date->toDateString()
                )->count(),
            ];
        })->values();

        return inertia('Dashboard/Index', [
            'stats' => $stats,
            'activity' => $activity,
            'specStatus' => [
                'verified' => LaptopSpec::where('verification_status', 'verified')->count(),
                'pending' => LaptopSpec::where('verification_status', 'pending')->count(),
                'rejected' => LaptopSpec::where('verification_status', 'rejected')->count(),
            ],
            'recentSessions' => DiagnosticSession::with(['user:id,name', 'laptopSpec:id,brand,model'])
                ->latest()
                ->limit(5)
                ->get(['id', 'user_id', 'laptop_spec_id', 'status', 'created_at']),
        ]);
    }
}
