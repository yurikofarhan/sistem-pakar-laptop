<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SortsRequests;
use App\Http\Resources\DiagnosticSessionResource;
use App\Http\Resources\RecommendationResource;
use App\Models\DiagnosticSession;
use App\Models\Recommendation;
use App\Services\ForwardChainingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DiagnosticSessionController extends Controller
{
    use SortsRequests;

    /** Kolom yang boleh diurutkan di halaman riwayat (whitelist). */
    private const INDEX_SORTABLE = ['created_at'];

    /** Kolom yang boleh diurutkan di API list (whitelist). */
    private const API_SORTABLE = ['created_at', 'status'];

    /** Nilai per_page yang diizinkan di API. */
    private const API_PER_PAGE_ALLOWED = [10, 25, 50];

    /** Key input_facts yang EKSKLUSIF mendukung multiple select (array). */
    private const MULTI_SELECT_ALLOWED = ['application', 'secondary_needs'];

    /** Daftar nilai yang diizinkan untuk tiap key multi-select. */
    private const MULTI_SELECT_ALLOWED_VALUES = [
        'application' => ['vscode', 'android-studio', 'docker', 'figma', 'photoshop', 'blender', 'sketchup', 'ms-office', 'browser'],
        'secondary_needs' => ['gaming', 'video-editing', 'data-science', 'cad-3d', 'vm-emulator'],
    ];

    /**
     * Validasi input_facts: izinkan array hanya untuk key multi-select
     * (application, secondary_needs) dengan elemen string dari daftar
     * yang diizinkan. Nilai scalar lain tetap diterima (kontrak lama).
     *
     * Mengembalikan aturan validasi Laravel.
     */
    private function inputFactsRules(): array
    {
        return [
            'input_facts' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    foreach ($value as $key => $val) {
                        if (is_array($val)) {
                            // Array hanya boleh untuk key multi-select.
                            if (!in_array($key, self::MULTI_SELECT_ALLOWED, true)) {
                                $fail("The {$attribute}.{$key} must be a scalar (string, numeric, or boolean) — array tidak diizinkan untuk field ini.");
                                continue;
                            }
                            // Setiap elemen harus string dan ada di daftar nilai yang diizinkan.
                            $allowed = self::MULTI_SELECT_ALLOWED_VALUES[$key] ?? [];
                            foreach ($val as $item) {
                                if (!is_string($item)) {
                                    $fail("The {$attribute}.{$key} must contain only strings.");
                                    continue;
                                }
                                if (!in_array($item, $allowed, true)) {
                                    $fail("The {$attribute}.{$key} contains unknown value \"{$item}\".");
                                }
                            }
                            continue;
                        }
                        if (is_object($val)) {
                            $fail("The {$attribute}.{$key} must be a scalar (string, numeric, or boolean).");
                        }
                    }
                },
            ],
        ];
    }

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
        $query = DiagnosticSession::query()
            ->where('user_id', $request->user()->id);

        // Pencarian pada fakta keperluan penggunaan (usage) di input_facts.
        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->search));
            $query->whereRaw('lower(input_facts->>?) like ?', ['usage', "%{$search}%"]);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        [$sortColumn, $sortDirection] = $this->resolveSort($request, self::INDEX_SORTABLE, 'created_at', 'desc');
        $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'desc'); // tiebreaker deterministik

        // Payload ringkas: halaman riwayat hanya butuh kolom inti sesi,
        // rekomendasi berperingkat, dan spec (brand/model) rekomendasi utama.
        $paginated = $query
            ->select(['id', 'user_id', 'status', 'input_facts', 'created_at'])
            ->with([
                'recommendations' => fn ($q) => $q
                    ->select(['id', 'diagnostic_session_id', 'laptop_spec_id', 'rank', 'match_details'])
                    ->orderBy('rank'),
                'recommendations.laptopSpec' => fn ($q) => $q->select(['id', 'brand', 'model']),
            ])
            ->paginate($this->resolvePerPage($request))
            ->withQueryString();

        // Normalisasi relasi ke camelCase untuk props Vue (laptopSpec).
        $paginated->getCollection()->transform(function ($session) {
            $session->setRelation(
                'recommendations',
                $session->recommendations->sortBy('rank')->values()->map(function ($rec) {
                    $rec->setAttribute('laptopSpec', $rec->getRelationValue('laptopSpec'));

                    return $rec;
                })
            );

            return $session;
        });

        return inertia('DiagnosticSession/Index', [
            'sessions' => $paginated,
            'filters' => [
                'search' => $request->search,
                'status' => $request->status,
            ],
            'sort' => ($sortDirection === 'desc' ? '-' : '') . $sortColumn,
        ]);
    }

    /**
     * Display a listing of diagnostic sessions (API, paginated).
     *
     * Hanya sesi milik user yang sedang login yang dikembalikan.
     * Query parameter didukung:
     *   - search    : cari value 'usage' di input_facts (fakta kebutuhan)
     *   - status    : filter status sesi (contoh: completed, pending)
     *   - sort      : whitelist kolom; '-created_at' = descending
     *   - per_page  : default 10, maksimum 50 (whitelist)
     *   - page      : halaman pagination
     *
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function indexApi(Request $request)
    {
        // Validasi parameter query (status & per_page).
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'max:50', 'in:pending,completed'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', 'max:50'],
        ]);

        $query = DiagnosticSession::query()
            ->where('user_id', $request->user()->id);

        // Pencarian pada fakta keperluan penggunaan (usage) di input_facts.
        if ($request->filled('search')) {
            $search = mb_strtolower(trim($request->search));
            $query->whereRaw('lower(input_facts->>?) like ?', ['usage', "%{$search}%"]);
        }

        if ($request->filled('status')) {
            $query->where('status', $validated['status']);
        }

        [$sortColumn, $sortDirection] = $this->resolveSort($request, self::API_SORTABLE, 'created_at', 'desc');
        $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'desc'); // tiebreaker deterministik

        $perPage = in_array((int) $request->query('per_page', 10), self::API_PER_PAGE_ALLOWED, true)
            ? (int) $request->query('per_page', 10)
            : 10;

        // Eager loading: rekomendasi seluruhnya (nanti ambil rank 1) + laptopSpec.
        // Tidak memuat relasi 'user' — data pemilik tidak dikirim ke client.
        $paginated = $query
            ->select([
                'id',
                'user_id',
                'status',
                'input_facts',
                'inference_result',
                'score',
                'created_at',
                'updated_at',
            ])
            ->with([
                'recommendations' => fn ($q) => $q
                    ->select(['id', 'diagnostic_session_id', 'laptop_spec_id', 'rank', 'match_reason', 'match_details'])
                    ->orderBy('rank'),
                'recommendations.laptopSpec' => fn ($q) => $q->select(['id', 'brand', 'model', 'price']),
            ])
            ->paginate($perPage)
            ->withQueryString();

        return DiagnosticSessionResource::collection($paginated);
    }

    /**
     * Store a newly created diagnostic session (API).
     */
    public function storeApi(Request $request, ForwardChainingService $service): JsonResponse
    {
        $validated = $request->validate($this->inputFactsRules());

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

            // Load relasi SEBELUM serialisasi agar data lengkap di response.
            $session->load('recommendations.laptopSpec');

            return response()->json([
                'success' => true,
                'message' => 'Diagnosis completed successfully',
                'data' => [
                    'session' => new DiagnosticSessionResource($session),
                    'recommendations_count' => $session->recommendations->count(),
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            // Jangan mengirim exception mentah ke client (bisa membocorkan
            // path/SQL/internal). Log untuk operator, respons hanya pesan generik.
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Diagnosis failed. Please try again.',
            ], 500);
        }
    }

    /**
     * Store a newly created diagnostic session (Web).
     */
    public function store(Request $request, ForwardChainingService $service)
    {
        $validated = $request->validate($this->inputFactsRules());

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
        $session = DiagnosticSession::with([
            'recommendations.laptopSpec',
        ])->findOrFail($id);

        // Otorisasi lewat DiagnosticSessionPolicy::view (hanya pemilik sesi),
        // sama dengan alur web show(). Non-pemilik -> 403.
        Gate::authorize('view', $session);

        return response()->json([
            'success' => true,
            'data' => new DiagnosticSessionResource($session),
        ]);
    }
}
