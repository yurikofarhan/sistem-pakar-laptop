<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\SortsRequests;
use App\Models\LaptopSpec;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaptopSpecController extends Controller
{
    use SortsRequests;

    /** Kolom yang boleh diurutkan di halaman daftar (whitelist). */
    private const INDEX_SORTABLE = ['brand', 'model', 'price', 'created_at'];

    /**
     * Display a listing of laptop specs.
     */
    public function index(Request $request)
    {
        $query = LaptopSpec::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('processor', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        [$sortColumn, $sortDirection] = $this->resolveSort($request, self::INDEX_SORTABLE, 'price');
        $query->orderBy($sortColumn, $sortDirection)
            ->orderBy('id', 'asc'); // tiebreaker deterministik

        return inertia('Admin/Laptop/Index', [
            'specs' => $query->paginate($this->resolvePerPage($request))->withQueryString(),
            'filters' => [
                'search' => $request->search,
                'is_active' => $request->input('is_active'),
            ],
            'sort' => ($sortDirection === 'desc' ? '-' : '') . $sortColumn,
        ]);
    }

    /**
     * Show the form for creating a new laptop spec.
     */
    public function create()
    {
        return inertia('Admin/Laptop/Create');
    }

    /**
     * Store a newly created laptop spec.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => [
                'required',
                'string',
                'max:255',
                // Kombinasi brand + model unik: pasangan yang sama tidak
                // boleh dibuat duplikat. Reactivation tetap mungkin karena
                // validasi ini hanya melindungi uniqueness pasangan.
                Rule::unique('laptop_specs', 'model')->where('brand', $request->input('brand')),
            ],
            'price' => 'required|numeric|min:0',
            'processor' => 'required|string|max:255',
            'ram_gb' => 'required|integer|min:0',
            'storage_gb' => 'required|integer|min:0',
            'graphics' => 'required|string|max:255',
            'battery_wh' => 'nullable|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
        ]);

        LaptopSpec::create($validated + [
            'verification_status' => 'verified',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return redirect()->route('admin.laptops.index')
            ->with('success', 'Data laptop berhasil ditambahkan.');
    }

    /**
     * Display the specified laptop spec.
     */
    public function show(string $id)
    {
        $spec = LaptopSpec::findOrFail($id);

        return inertia('Admin/Laptop/Show', [
            'spec' => $spec,
        ]);
    }

    /**
     * Show the form for editing the specified laptop spec.
     */
    public function edit(string $id)
    {
        $spec = LaptopSpec::findOrFail($id);

        return inertia('Admin/Laptop/Edit', [
            'spec' => $spec,
        ]);
    }

    /**
     * Update the specified laptop spec.
     */
    public function update(Request $request, string $id)
    {
        $spec = LaptopSpec::findOrFail($id);

        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => [
                'required',
                'string',
                'max:255',
                // Kecualikan record yang sedang diedit agar data sama
                // tetap bisa disimpan tanpa dianggap duplikat.
                Rule::unique('laptop_specs', 'model')
                    ->where('brand', $request->input('brand'))
                    ->ignore($spec->id),
            ],
            'price' => 'required|numeric|min:0',
            'processor' => 'required|string|max:255',
            'ram_gb' => 'required|integer|min:0',
            'storage_gb' => 'required|integer|min:0',
            'graphics' => 'required|string|max:255',
            'battery_wh' => 'nullable|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
        ]);

        $spec->update($validated + [
            'verification_status' => 'verified',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'verification_note' => null,
        ]);

        return redirect()->route('admin.laptops.index')
            ->with('success', 'Data laptop berhasil diperbarui.');
    }

    /**
     * Soft delete (deactivate) the specified laptop spec.
     */
    public function destroy(string $id)
    {
        $spec = LaptopSpec::findOrFail($id);
        $spec->update(['is_active' => false]);

        return redirect()->route('admin.laptops.index')
            ->with('success', 'Data laptop berhasil dinonaktifkan.');
    }

    /**
     * Aktifkan kembali laptop yang telah dinonaktifkan (admin-only).
     *
     * Hanya mengubah is_active ke true; record tidak dibuat ulang.
     * Laptop nonaktif tidak ikut rekomendasi pengguna (pemfilteran
     * is_active di generateRecommendations), sehingga setelah diaktifkan
     * laptop baru muncul kembali di katalog.
     */
    public function activate(string $id)
    {
        $spec = LaptopSpec::findOrFail($id);

        if ($spec->is_active) {
            return redirect()->route('admin.laptops.index')
                ->with('success', 'Laptop sudah dalam status aktif.');
        }

        $spec->update(['is_active' => true]);

        return redirect()->route('admin.laptops.index')
            ->with('success', 'Laptop berhasil diaktifkan kembali.');
    }
}