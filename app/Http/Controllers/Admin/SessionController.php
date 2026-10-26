<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\SortsRequests;
use App\Models\DiagnosticSession;
use Illuminate\Http\Request;

/**
 * Manajemen riwayat diagnosis untuk admin.
 *
 * Hanya admin (middleware `admin`) — seluruh sesi diagnosis lintas
 * pengguna. Data yang ditampilkan berasal dari kolom yang benar-benar
 * disimpan: input_facts, inference_result (log + final_facts), status,
 * dan rekomendasi. Tidak ada data inferensi palsu.
 *
 * Read-only: tidak ada route create/update/destroy. Penghapusan sesi
 * tidak disediakan agar riwayat dan integritas referensi tetap aman.
 */
class SessionController extends Controller
{
    use SortsRequests;

    /** Kolom yang boleh diurutkan di halaman daftar (whitelist). */
    private const INDEX_SORTABLE = ['created_at'];

    /**
     * Daftar sesi diagnosis seluruh pengguna (admin-only).
     */
    public function index(Request $request)
    {
        $query = DiagnosticSession::query()
            ->with('user:id,name,email');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('lower(input_facts->>?) like ?', ['usage', '%' . mb_strtolower($search) . '%']);
                $q->orWhereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', '%' . $search . '%')
                      ->orWhere('email', 'like', '%' . $search . '%');
                });
            });
        }

        if ($request->filled('status') && in_array($request->status, ['pending', 'completed', 'failed'], true)) {
            $query->where('status', $request->status);
        }

        [$sortColumn, $sortDirection] = $this->resolveSort($request, self::INDEX_SORTABLE, 'created_at', 'desc');
        $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'desc'); // tiebreaker deterministik

        $paginated = $query
            ->select(['id', 'user_id', 'status', 'input_facts', 'created_at'])
            ->withCount('recommendations')
            ->paginate($this->resolvePerPage($request))
            ->withQueryString();

        return inertia('Admin/Session/Index', [
            'sessions' => $paginated,
            'filters' => [
                'search' => $request->search,
                'status' => $request->status,
            ],
            'sort' => ($sortDirection === 'desc' ? '-' : '') . $sortColumn,
        ]);
    }

    /**
     * Detail satu sesi diagnosis (admin-only).
     */
    public function show(string $id)
    {
        $session = DiagnosticSession::with(['user:id,name,email', 'recommendations.laptopSpec'])
            ->findOrFail($id);

        // Normalisasi relasi ke camelCase (pola DiagnosticSessionController::show).
        $recommendations = $session->recommendations
            ->sortBy('rank')
            ->values()
            ->map(function ($rec) {
                $data = $rec->toArray();
                if (array_key_exists('laptop_spec', $data)) {
                    $data['laptopSpec'] = $data['laptop_spec'];
                }

                return $data;
            });

        return inertia('Admin/Session/Show', [
            'session' => $session,
            'recommendations' => $recommendations,
        ]);
    }
}
