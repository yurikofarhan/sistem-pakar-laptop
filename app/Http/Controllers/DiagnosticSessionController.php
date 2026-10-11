<?php

namespace App\Http\Controllers;

use App\Models\DiagnosticSession;
use App\Models\Recommendation;
use App\Services\ForwardChainingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DiagnosticSessionController extends Controller
{
    /**
     * Display the create form.
     */
    public function create()
    {
        // Form diagnosis hanya menerima fakta mentah (input_facts);
        // katalog laptop tidak dipakai halaman ini sehingga tidak dikirim.
        return inertia('DiagnosticSession/Create');
    }

    /**
     * Display a listing of diagnostic sessions.
     */
    public function index(Request $request)
    {
        $query = DiagnosticSession::with(['user', 'recommendations.laptopSpec'])
            ->where('user_id', $request->user()->id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $paginated = $query->orderBy('created_at', 'desc')->paginate(15);

        // Normalisasi relasi ke camelCase untuk props Vue (laptopSpec).
        $paginated->getCollection()->transform(function ($session) {
            $session->setRelation(
                'recommendations',
                $session->recommendations->map(function ($rec) {
                    $rec->setAttribute('laptopSpec', $rec->getRelationValue('laptopSpec'));

                    return $rec;
                })
            );

            return $session;
        });

        return inertia('DiagnosticSession/Index', [
            'sessions' => $paginated,
        ]);
    }

    /**
     * Store a newly created diagnostic session (API).
     */
    public function storeApi(Request $request, ForwardChainingService $service): JsonResponse
    {
        $validated = $request->validate([
            'input_facts' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    foreach ($value as $key => $val) {
                        if (is_array($val) || is_object($val)) {
                            $fail("The {$attribute}.{$key} must be a scalar (string, numeric, or boolean).");
                        }
                    }
                },
            ],
        ]);

        try {
            DB::beginTransaction();

            $session = DiagnosticSession::create([
                'user_id' => $request->user()->id,
                'input_facts' => $validated['input_facts'],
                'status' => 'pending',
            ]);

            $service->infer($session);

            $candidates = $service->generateRecommendations($session);
            $service->saveRecommendations($session, $candidates);

            $session->score = null;
            $session->status = 'completed';
            $session->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Diagnosis completed successfully',
                'data' => [
                    'session' => $session->load('recommendations.laptopSpec'),
                    'recommendations_count' => count($candidates),
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Diagnosis failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created diagnostic session (Web).
     */
    public function store(Request $request, ForwardChainingService $service)
    {
        $validated = $request->validate([
            'input_facts' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    foreach ($value as $key => $val) {
                        if (is_array($val) || is_object($val)) {
                            $fail("The {$attribute}.{$key} must be a scalar (string, numeric, or boolean).");
                        }
                    }
                },
            ],
        ]);

        try {
            DB::beginTransaction();

            $session = DiagnosticSession::create([
                'user_id' => $request->user()->id,
                'input_facts' => $validated['input_facts'],
                'status' => 'pending',
            ]);

            $service->infer($session);

            $candidates = $service->generateRecommendations($session);
            $service->saveRecommendations($session, $candidates);

            $session->score = null;
            $session->status = 'completed';
            $session->save();

            DB::commit();

            return redirect()->route('diagnostic-sessions.show', $session)
                ->with('success', 'Diagnosis selesai. Berikut rekomendasi untuk Anda.');
        } catch (\Throwable $e) {
            DB::rollBack();

            // Jangan menampilkan exception mentah ke pengguna.
            return back()->with('error', 'Terjadi kesalahan saat memproses diagnosis. Silakan coba lagi.');
        }
    }

    /**
     * Display the specified diagnostic session.
     */
    public function show(Request $request, string $id)
    {
        $session = DiagnosticSession::with(['user', 'recommendations.laptopSpec'])
            ->findOrFail($id);

        Gate::authorize('view', $session);

        // Normalisasi ke camelCase agar cocok dengan props Vue (laptopSpec).
        // Laravel serialize relasi sebagai snake_case (laptop_spec).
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

        // Flag hasil: sesuai bila ada kandidat status `sesuai`
        // (semua persyaratan boolean lolos). Data lama tetap dibaca via
        // flag turunan `full_match` yang disimpan di match_details.
        $hasFullMatch = $recommendations->contains(
            function ($rec) {
                $details = $rec['match_details'] ?? [];
                if (($details['status'] ?? null) === 'sesuai') {
                    return true;
                }

                return ($details['full_match'] ?? false) === true;
            }
        );

        return inertia('DiagnosticSession/Show', [
            'session' => $session,
            'recommendations' => $recommendations,
            'hasFullMatch' => $hasFullMatch,
            'isCompromise' => $recommendations->isNotEmpty() && ! $hasFullMatch,
        ]);
    }

    /**
     * Display the specified diagnostic session (API).
     */
    public function showApi(string $id): JsonResponse
    {
        $session = DiagnosticSession::with(['user', 'recommendations.laptopSpec'])->findOrFail($id);

        // Otorisasi lewat DiagnosticSessionPolicy::view (hanya pemilik sesi),
        // sama dengan alur web show(). Non-pemilik -> 403.
        Gate::authorize('view', $session);

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }
}
