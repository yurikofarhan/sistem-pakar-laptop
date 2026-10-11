<?php

namespace App\Http\Controllers;

use App\Models\DiagnosticSession;
use App\Models\LaptopSpec;
use App\Models\Rule;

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
            'users_count' => \App\Models\User::count(),
        ];

        return inertia('Dashboard/Index', [
            'stats' => $stats,
        ]);
    }
}