<?php

namespace App\Http\Controllers;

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

        if ($request->has('brand')) {
            $query->where('brand', $request->brand);
        }

        if ($request->has('processor')) {
            $query->where('processor', 'like', '%' . $request->processor . '%');
        }

        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        if ($request->has('min_ram')) {
            $query->where('ram_gb', '>=', $request->min_ram);
        }

        return inertia('LaptopSpec/Index', [
            'specs' => $query->orderBy('price', 'asc')->paginate(15),
            'brands' => LaptopSpec::select('brand')->distinct()->pluck('brand'),
            'processors' => LaptopSpec::select('processor')->distinct()->pluck('processor'),
        ]);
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

        return redirect()->route('laptop-specs.index');
    }

    /**
     * Display the specified laptop spec.
     */
    public function show(string $id)
    {
        $spec = LaptopSpec::findOrFail($id);
        return inertia('LaptopSpec/Show', [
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

        return redirect()->route('laptop-specs.index');
    }

    /**
     * Remove the specified laptop spec.
     */
    public function destroy(string $id)
    {
        $spec = LaptopSpec::findOrFail($id);
        $spec->delete();

        return redirect()->route('laptop-specs.index');
    }
}
