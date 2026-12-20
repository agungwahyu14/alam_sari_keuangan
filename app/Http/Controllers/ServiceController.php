<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Display the layanan index view (SPA entry).
     */
    public function index()
    {
        return view('layanan.index');
    }

    /**
     * Return all services as JSON for DataTables.
     */
    public function data()
    {
        $services = Service::select(['id', 'name', 'property_type', 'location', 'price', 'requires_notary', 'notary_fee', 'status'])->get();
        \Log::info($services);
        return response()->json([
            'draw' => request()->get('draw'),
            'recordsTotal' => $services->count(),
            'recordsFiltered' => $services->count(),
            'data' => $services
        ]);
    }

    /**
     * Store a newly created service (AJAX).
     */
    public function store(Request $request)
    {
        // Prevent employees from creating services
        if (auth()->user()->role === 'agen') {
            return response()->json(['error' => 'Karyawan tidak dapat menambah properti (hanya admin).'], 403);
        }
        
        $this->prepareServiceInput($request);

        $validated = $request->validate([
            'name' => 'required|string|unique:services,name',
            'property_type' => 'required|in:rumah,tanah,ruko,apartemen,villa,gudang',
            'location' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'requires_notary' => 'boolean',
            'notary_fee' => 'required_if:requires_notary,1|nullable|integer|min:0',
            'status' => 'required|in:available,sold,pending',
            'description' => 'nullable|string',
        ]);
        $validated['notary_fee'] = !empty($validated['requires_notary']) ? (int) ($validated['notary_fee'] ?? 0) : 0;
        $service = Service::create($validated);
        return response()->json(['success' => true, 'message' => 'Properti berhasil ditambahkan.', 'service' => $service]);
    }

    /**
     * Return the specified service as JSON.
     */
    public function show(Service $layanan)
    {
        return response()->json($layanan);
    }

    /**
     * Show the form for editing the specified service.
     */
    public function edit(Service $layanan)
    {
        // Prevent employees from editing services
        if (auth()->user()->role === 'agen') {
            return response()->json(['error' => 'Karyawan tidak diizinkan mengedit layanan.'], 403);
        }
        
        return response()->json($layanan);
    }

    /**
     * Update the specified service (AJAX).
     */
    public function update(Request $request, Service $layanan)
    {
        // Prevent employees from updating services
        if (auth()->user()->role === 'agen') {
            return response()->json(['error' => 'Karyawan tidak dapat mengedit properti (hanya admin).'], 403);
        }
        
        $this->prepareServiceInput($request);

        $validated = $request->validate([
            'name' => 'required|string|unique:services,name,' . $layanan->id,
            'property_type' => 'required|in:rumah,tanah,ruko,apartemen,villa,gudang',
            'location' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'requires_notary' => 'boolean',
            'notary_fee' => 'required_if:requires_notary,1|nullable|integer|min:0',
            'status' => 'required|in:available,sold,pending',
            'description' => 'nullable|string',
        ]);
        $validated['notary_fee'] = !empty($validated['requires_notary']) ? (int) ($validated['notary_fee'] ?? 0) : 0;
        $layanan->update($validated);
        return response()->json(['success' => true, 'message' => 'Properti berhasil diperbarui.', 'service' => $layanan]);
    }

    /**
     * Delete the specified service (AJAX).
     */
    public function destroy(Service $layanan)
    {
        // Prevent employees from deleting services
        if (auth()->user()->role === 'agen') {
            return response()->json(['error' => 'Karyawan tidak dapat menghapus properti (hanya admin).'], 403);
        }
        
        $layanan->delete();
        return response()->json(['success' => true, 'message' => 'Properti berhasil dihapus.']);
    }

    /**
     * Normalize Rupiah formatted fields and checkbox boolean before validation.
     */
    private function prepareServiceInput(Request $request): void
    {
        $requiresNotary = $request->boolean('requires_notary');
        $merged = ['requires_notary' => $requiresNotary];

        foreach (['price', 'notary_fee'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $cleaned = preg_replace('/^Rp\.?\s*/i', '', trim($value));
                if (preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned)) {
                    $cleaned = str_replace('.', '', $cleaned);
                }
                $merged[$field] = $cleaned === '' ? null : $cleaned;
            }
        }

        if (!$requiresNotary) {
            $merged['notary_fee'] = 0;
        }

        $request->merge($merged);
    }
}
