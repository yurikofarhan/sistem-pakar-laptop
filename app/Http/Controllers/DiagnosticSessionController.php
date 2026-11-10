<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SortsRequests;
use App\Http\Resources\DiagnosticSessionResource;
use App\Models\DiagnosticSession;
use App\Services\ConsultationSchemaService;
use App\Services\ForwardChainingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class DiagnosticSessionController extends Controller
{
    use SortsRequests;

    /** Kolom yang boleh diurutkan di halaman riwayat (whitelist). */
    private const INDEX_SORTABLE = ['created_at'];

    /** Kolom yang boleh diurutkan di API list (whitelist). */
    private const API_SORTABLE = ['created_at', 'status'];

    /** Nilai per_page yang diizinkan di API. */
    private const API_PER_PAGE_ALLOWED = [10, 25, 50];

    private ConsultationSchemaService $schemaService;

    public function __construct(ConsultationSchemaService $schemaService)
    {
        $this->schemaService = $schemaService;
    }

    /**
     * Validasi input_facts menggunakan schema dari database atau registry fallback.
     * Izinkan array hanya untuk field multi-select dengan elemen dari pilihan aktif.
     * Scalar lain diterima untuk backward compatibility (kontrak API lama).
     */
    private function inputFactsRules(): array
    {
        // Fact key lama yang tidak lagi ada di wizard tetapi tetap diterima
        // untuk kompatibilitas API/klien lama.
        $legacyKeys = [
            'processor', 'ram_gb', 'storage_gb',
            'budget', 'graphics', 'portable', 'weight_kg', 'battery_wh',
        ];

        $schema = $this->schemaService->formSchema();
        $schemaByKey = [];
        foreach ($schema as $field) {
            $schemaByKey[$field['field_key']] = $field;
        }

        return [
            'wizard' => ['sometimes', 'boolean'],
            'input_facts' => [
                'required',
                'array',
                function ($attribute, $value, $fail) use ($schemaByKey, $legacyKeys) {
                    foreach ($value as $key => $val) {
                        $fieldConfig = $schemaByKey[$key] ?? null;

                        if (is_array($val)) {
                            // Array hanya untuk field multi-select
                            if (! $fieldConfig || $fieldConfig['type'] !== 'multi') {
                                $fail("The {$attribute}.{$key} must be a scalar — array tidak diizinkan untuk field ini.");

                                continue;
                            }

                            // Elemen harus string dan ada di pilihan aktif
                            $allowedValues = array_map(fn ($opt) => $opt['value'], $fieldConfig['options']);
                            foreach ($val as $item) {
                                if (! is_string($item)) {
                                    $fail("The {$attribute}.{$key} must contain only strings.");

                                    continue;
                                }
                                if (! in_array($item, $allowedValues, true)) {
                                    $fail("The {$attribute}.{$key} contains unknown value \"{$item}\".");
                                }
                            }

                            continue;
                        }

                        if (is_object($val)) {
                            $fail("The {$attribute}.{$key} must be a scalar (string, numeric, or boolean).");

                            continue;
                        }

                        // Tolak fact key yang tidak dikenal, kecuali key lama.
                        if (! $fieldConfig && ! in_array($key, $legacyKeys, true)) {
                            $fail("The {$attribute}.{$key} is not a known consultation field.");
                        }
                    }

                    // Wizard interaktif: tegakkan field wajib sesuai schema.
                    // API/klien lama tanpa flag wizard tetap menerima fakta parsial.
                    if (request()->boolean('wizard')) {
                        foreach ($this->schemaService->validateInputFacts($value) as $message) {
                            $fail($message);
                        }
                    }
                },
            ],
        ];
    }

    /**
     * Display the create form dengan schema dinamis dari database atau registry.
     */
    public function create()
    {
        return inertia('DiagnosticSession/Create', [
            'schema' => $this->schemaService->formSchema(),
        ]);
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
            'sort' => ($sortDirection === 'desc' ? '-' : '').$sortColumn,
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
     * @return AnonymousResourceCollection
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
            $session = DB::transaction(function () use ($request, $validated, $service): DiagnosticSession {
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

                return $session;
            });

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
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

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
        $diagnosticStage = 'starting transaction';
        Log::info('Diagnostic request started', ['user_id' => $request->user()->id]);

        $databaseConnection = DB::connection();
        $databaseConnection->listen(function ($query) use (&$diagnosticStage, $request): void {
            Log::debug('Diagnostic SQL executed', [
                'stage' => $diagnosticStage,
                'user_id' => $request->user()->id,
                'sql' => $query->sql,
                'time_ms' => $query->time,
            ]);
        });

        try {
            $session = DB::transaction(function () use ($request, $validated, $service, &$diagnosticStage): DiagnosticSession {
                $diagnosticStage = 'creating session';
                $session = DiagnosticSession::create([
                    'user_id' => $request->user()->id,
                    'input_facts' => $validated['input_facts'],
                    'status' => 'pending',
                ]);

                $diagnosticStage = 'running inference';
                $service->infer($session);

                $diagnosticStage = 'generating recommendations';
                $candidates = $service->generateRecommendations($session);

                $diagnosticStage = 'saving recommendations';
                $service->saveRecommendations($session, $candidates);

                $diagnosticStage = 'completing session';
                $session->score = null;
                $session->status = 'completed';
                $session->save();

                $diagnosticStage = 'committing transaction';

                return $session;
            });

            return redirect()->route('diagnostic-sessions.show', $session)
                ->with('success', 'Diagnosis selesai. Berikut rekomendasi untuk Anda.');
        } catch (\Throwable $e) {
            $databaseConnection = DB::connection();
            $transactionLevelBeforeRollback = $databaseConnection->transactionLevel();
            $originalException = $e;
            while ($originalException->getPrevious() !== null) {
                $originalException = $originalException->getPrevious();
            }

            Log::error('Diagnostic processing failed before rollback', [
                'stage' => $diagnosticStage,
                'user_id' => $request->user()->id,
                'transaction_level' => $transactionLevelBeforeRollback,
                'exception_class' => $e::class,
                'exception_code' => $e->getCode(),
                'exception_message' => $e->getMessage(),
                'root_exception_class' => $originalException::class,
                'root_exception_code' => $originalException->getCode(),
                'root_exception_message' => $originalException->getMessage(),
            ]);

            if ($databaseConnection->transactionLevel() > 0) {
                DB::rollBack();
            }

            $errorMessage = $request->user()->canAccessAdmin()
                ? 'Diagnostic failed: '.$originalException->getMessage()
                : 'Terjadi kesalahan saat memproses diagnosis. Silakan coba lagi.';

            return back()->with('error', $errorMessage);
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
