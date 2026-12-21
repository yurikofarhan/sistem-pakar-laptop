<?php

namespace App\Http\Controllers;

use App\Models\LaptopSpec;
use App\Models\LaptopVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Panel teknisi: pengelolaan + verifikasi spesifikasi laptop.
 *
 * Aturan keamanan:
 * - Akses dijaga middleware `teknisi` (admin + teknisi).
 * - Teknisi tidak boleh menyetujui/menolak pengajuan miliknya sendiri.
 * - Penolakan wajib disertai alasan.
 * - Hanya spesifikasi berstatus `verified` yang dipakai rekomendasi
 *   (lihat ForwardChainingService::generateRecommendations).
 */
class TeknisiController extends Controller
{
    private function rules(?LaptopSpec $spec = null): array
    {
        return [
            'brand' => 'required|string|max:255',
            'model' => [
                'required',
                'string',
                'max:255',
                Rule::unique('laptop_specs', 'model')
                    ->where('brand', request()->input('brand'))
                    ->ignore($spec?->id),
            ],
            'price' => 'required|numeric|min:0',
            'processor' => 'required|string|max:255',
            'ram_gb' => 'required|integer|min:0',
            'storage_gb' => 'required|integer|min:0',
            'graphics' => 'required|string|max:255',
            'battery_wh' => 'nullable|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
        ];
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();

        return inertia('Teknisi/Dashboard', [
            'stats' => [
                'my_submissions' => LaptopSpec::where('submitted_by', $user->id)->count(),
                'pending' => LaptopSpec::where('verification_status', 'pending')->count(),
                'verified' => LaptopSpec::where('submitted_by', $user->id)
                    ->where('verification_status', 'verified')->count(),
                'need_review' => LaptopSpec::where('verification_status', 'pending')
                    ->when(! $user->canAccessAdmin(), fn ($q) => $q->where('submitted_by', '!=', $user->id))
                    ->count(),
            ],
            'recent' => LaptopSpec::with(['submitter:id,name'])
                ->where('submitted_by', $user->id)
                ->latest()
                ->limit(5)
                ->get(['id', 'brand', 'model', 'verification_status', 'submitted_by', 'created_at']),
        ]);
    }

    public function index(Request $request)
    {
        $query = LaptopSpec::query()->with(['submitter:id,name', 'verifier:id,name']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('processor', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('verification_status', $request->input('status'));
        }

        return inertia('Teknisi/Laptop/Index', [
            'specs' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => [
                'search' => $request->search,
                'status' => $request->input('status'),
            ],
            'canManageAll' => $request->user()->canAccessAdmin(),
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function create()
    {
        return inertia('Teknisi/Laptop/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $user = $request->user();

        DB::transaction(function () use ($validated, $user) {
            $spec = LaptopSpec::create($validated + [
                'verification_status' => 'pending',
                'submitted_by' => $user->id,
            ]);

            LaptopVerification::create([
                'laptop_spec_id' => $spec->id,
                'submitted_by' => $user->id,
                'status' => 'pending',
            ]);
        });

        return redirect()->route('teknisi.submissions.index')
            ->with('success', 'Spesifikasi diajukan. Menunggu verifikasi teknisi lain.');
    }

    public function edit(Request $request, LaptopSpec $laptop)
    {
        $this->authorizeManage($request, $laptop);

        return inertia('Teknisi/Laptop/Edit', [
            'spec' => $laptop,
        ]);
    }

    public function update(Request $request, LaptopSpec $laptop)
    {
        $this->authorizeManage($request, $laptop);

        $validated = $request->validate($this->rules($laptop));
        $user = $request->user();

        DB::transaction(function () use ($laptop, $validated, $user) {
            if ($user->canAccessAdmin()) {
                $laptop->update($validated + [
                    'verification_status' => 'verified',
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                    'verification_note' => null,
                ]);

                return;
            }

            $laptop->update($validated + [
                'verification_status' => 'pending',
                'submitted_by' => $user->id,
                'verified_by' => null,
                'verified_at' => null,
                'verification_note' => null,
            ]);

            LaptopVerification::create([
                'laptop_spec_id' => $laptop->id,
                'submitted_by' => $user->id,
                'status' => 'pending',
            ]);
        });

        return redirect()->route('teknisi.submissions.index')
            ->with('success', 'Perubahan diajukan ulang untuk verifikasi.');
    }

    public function destroy(Request $request, LaptopSpec $laptop)
    {
        $this->authorizeManage($request, $laptop);

        abort_unless($laptop->verification_status === 'pending', 422, 'Hanya pengajuan yang menunggu verifikasi yang dapat dihapus.');

        $laptop->delete();

        return redirect()->route('teknisi.submissions.index')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }

    public function submissions(Request $request)
    {
        $specs = LaptopSpec::query()
            ->where('submitted_by', $request->user()->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return inertia('Teknisi/Submission/Index', [
            'specs' => $specs,
        ]);
    }

    public function verifications(Request $request)
    {
        $user = $request->user();

        abort_unless($user->canAccessAdmin(), 403);

        $specs = LaptopSpec::query()
            ->with(['submitter:id,name'])
            ->where('verification_status', 'pending')
            ->oldest()
            ->paginate(10)
            ->withQueryString();

        return inertia('Teknisi/Verification/Index', [
            'specs' => $specs,
        ]);
    }

    public function approve(Request $request, LaptopSpec $laptop)
    {
        $this->authorizeReview($request, $laptop);

        $validated = $request->validate([
            'note' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($laptop, $request, $validated) {
            $laptop->update([
                'verification_status' => 'verified',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'verification_note' => $validated['note'] ?? null,
            ]);

            LaptopVerification::create([
                'laptop_spec_id' => $laptop->id,
                'submitted_by' => $laptop->submitted_by,
                'reviewed_by' => $request->user()->id,
                'status' => 'approved',
                'note' => $validated['note'] ?? null,
            ]);
        });

        return back()->with('success', 'Spesifikasi berhasil diverifikasi.');
    }

    public function reject(Request $request, LaptopSpec $laptop)
    {
        $this->authorizeReview($request, $laptop);

        $validated = $request->validate([
            'note' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($laptop, $request, $validated) {
            $laptop->update([
                'verification_status' => 'rejected',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'verification_note' => $validated['note'],
            ]);

            LaptopVerification::create([
                'laptop_spec_id' => $laptop->id,
                'submitted_by' => $laptop->submitted_by,
                'reviewed_by' => $request->user()->id,
                'status' => 'rejected',
                'note' => $validated['note'],
            ]);
        });

        return back()->with('success', 'Pengajuan ditolak dengan alasan tersimpan.');
    }

    public function history(Request $request)
    {
        $user = $request->user();

        $verifications = LaptopVerification::query()
            ->with(['laptopSpec:id,brand,model', 'submitter:id,name', 'reviewer:id,name'])
            ->where(function ($q) use ($user) {
                $q->where('submitted_by', $user->id)
                    ->orWhere('reviewed_by', $user->id);
            })
            ->latest()
            ->paginate(15);

        return inertia('Teknisi/Verification/History', [
            'verifications' => $verifications,
        ]);
    }

    /**
     * Teknisi tidak boleh meninjau pengajuan sendiri.
     */
    private function authorizeReview(Request $request, LaptopSpec $laptop): void
    {
        $user = $request->user();

        abort_unless($laptop->verification_status === 'pending', 422, 'Spesifikasi tidak dalam status menunggu verifikasi.');
        abort_if(! $user->canAccessAdmin() && $laptop->submitted_by === $user->id, 403, 'Anda tidak dapat meninjau pengajuan sendiri.');
    }

    /**
     * Teknisi hanya boleh mengubah spesifikasi yang ia ajukan; admin bebas.
     */
    private function authorizeManage(Request $request, LaptopSpec $laptop): void
    {
        $user = $request->user();

        abort_if(
            ! $user->canAccessAdmin() && $laptop->submitted_by !== $user->id,
            403,
            'Anda hanya dapat mengubah spesifikasi yang Anda ajukan.'
        );
    }
}
