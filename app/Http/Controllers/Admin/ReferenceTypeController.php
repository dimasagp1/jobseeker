<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferenceType;
use App\Support\ListReturnRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceTypeController extends Controller
{
    public function index(Request $request): Response
    {
        $items = [
            'data' => [],
            'links' => [],
        ];

        if (Schema::hasTable('reference_types')) {
            $query = ReferenceType::withCount('references');
            if ($request->filled('search')) {
                $query->where('name', 'like', '%' . $request->search . '%');
            }

            $items = $query->latest()->paginate(12)->withQueryString()->through(fn ($rt) => [
                'id' => $rt->id,
                'name' => $rt->name,
                'slug' => $rt->slug,
                'description' => $rt->description,
                'is_active' => (bool) $rt->is_active,
                'usage_count' => $rt->references_count ?? 0,
            ]);
        }

        return Inertia::render('Admin/Master/CrudIndex', [
            'title' => 'Jenis Referensi Kerja',
            'subtitle' => 'Master kategori referensi pelamar (akses Admin HR & Superadmin).',
            'endpoint' => '/admin/reference-types',
            'usageLabel' => 'Referensi',
            'hasDescription' => true,
            'items' => $items,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.reference-types.index');
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['slug'] = ReferenceType::generateUniqueSlug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        ReferenceType::create($validated);

        return ListReturnRedirect::to($request, 'admin.reference-types.index', '/admin/reference-types')
            ->with('success', 'Jenis referensi berhasil ditambahkan.');
    }

    public function edit(ReferenceType $referenceType)
    {
        return redirect()->route('admin.reference-types.index');
    }

    public function update(Request $request, ReferenceType $referenceType)
    {
        $validated = $this->validatePayload($request, $referenceType->id);

        if ($referenceType->name !== $validated['name']) {
            $validated['slug'] = ReferenceType::generateUniqueSlug($validated['name'], $referenceType->id);
        }

        $validated['is_active'] = $request->boolean('is_active', true);

        $referenceType->update($validated);

        return ListReturnRedirect::to($request, 'admin.reference-types.index', '/admin/reference-types')
            ->with('success', 'Jenis referensi berhasil diperbarui.');
    }

    public function destroy(Request $request, ReferenceType $referenceType)
    {
        if ($referenceType->references()->exists()) {
            return back()->with('error', 'Jenis referensi tidak dapat dihapus karena sudah digunakan pada data lamaran.');
        }

        $referenceType->delete();

        return ListReturnRedirect::to($request, 'admin.reference-types.index', '/admin/reference-types')
            ->with('success', 'Jenis referensi berhasil dihapus.');
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = 'unique:reference_types,name' . ($ignoreId ? ',' . $ignoreId : '');

        return $request->validate([
            'name' => ['required', 'string', 'max:255', $uniqueRule],
            'description' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama jenis referensi wajib diisi.',
            'name.unique' => 'Nama jenis referensi tersebut sudah terdaftar.',
        ]);
    }
}
