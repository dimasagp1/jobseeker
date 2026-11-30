<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferenceType;
use Illuminate\Http\Request;

class ReferenceTypeController extends Controller
{
    /**
     * Menampilkan daftar master jenis referensi kerja.
     */
    public function index()
    {
        $referenceTypes = ReferenceType::withCount('references')->latest()->paginate(10);
        return view('admin.reference-types.index', compact('referenceTypes'));
    }

    /**
     * Menampilkan form tambah jenis referensi baru.
     */
    public function create()
    {
        return view('admin.reference-types.create');
    }

    /**
     * Menyimpan jenis referensi baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['slug'] = ReferenceType::generateUniqueSlug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active');

        ReferenceType::create($validated);

        return redirect()->route('admin.reference-types.index')
            ->with('success', 'Jenis referensi berhasil ditambahkan.');
    }

    /**
     * Menampilkan form ubah jenis referensi.
     */
    public function edit(ReferenceType $referenceType)
    {
        return view('admin.reference-types.edit', compact('referenceType'));
    }

    /**
     * Memperbarui data jenis referensi.
     */
    public function update(Request $request, ReferenceType $referenceType)
    {
        $validated = $this->validatePayload($request, $referenceType->id);

        if ($referenceType->name !== $validated['name']) {
            $validated['slug'] = ReferenceType::generateUniqueSlug($validated['name'], $referenceType->id);
        }

        $validated['is_active'] = $request->boolean('is_active');

        $referenceType->update($validated);

        return redirect()->route('admin.reference-types.index')
            ->with('success', 'Jenis referensi berhasil diperbarui.');
    }

    /**
     * Menghapus jenis referensi jika belum pernah digunakan oleh pelamar.
     */
    public function destroy(ReferenceType $referenceType)
    {
        if ($referenceType->references()->exists()) {
            return back()->with('error', 'Jenis referensi tidak dapat dihapus karena sudah digunakan pada data lamaran. Nonaktifkan statusnya jika tidak ingin ditampilkan lagi.');
        }

        $referenceType->delete();

        return redirect()->route('admin.reference-types.index')
            ->with('success', 'Jenis referensi berhasil dihapus.');
    }

    /**
     * Memvalidasi input master jenis referensi.
     */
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

