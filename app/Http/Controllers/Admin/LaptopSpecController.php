<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaptopSpec;
use Illuminate\Http\Request;

class LaptopSpecController extends Controller
{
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

        return inertia('Admin/Laptop/Index', [
            'specs' => $query->orderBy('price', 'asc')->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $request->search,
            ],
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
            'model' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'processor' => 'required|string|max:255',
            'ram_gb' => 'required|integer|min:0',
            'storage_gb' => 'required|integer|min:0',
            'graphics' => 'required|string|max:255',
            'battery_wh' => 'nullable|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
        ]);

        LaptopSpec::create($validated);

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
            'model' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'processor' => 'required|string|max:255',
            'ram_gb' => 'required|integer|min:0',
            'storage_gb' => 'required|integer|min:0',
            'graphics' => 'required|string|max:255',
            'battery_wh' => 'nullable|numeric|min:0',
            'weight_kg' => 'required|numeric|min:0',
        ]);

        $spec->update($validated);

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
}