<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobLocation;
use App\Support\ListReturnRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(Request $request): Response
    {
        $query = JobLocation::withCount('jobs');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $items = $query->latest()->paginate(12)->withQueryString()->through(fn ($loc) => [
            'id' => $loc->id,
            'name' => $loc->name,
            'slug' => $loc->slug,
            'description' => null,
            'is_active' => (bool) $loc->is_active,
            'usage_count' => $loc->jobs_count ?? 0,
        ]);

        return Inertia::render('Admin/Master/CrudIndex', [
            'title' => 'Lokasi Penempatan',
            'subtitle' => 'Master kota & wilayah penempatan kerja (akses Admin HR & Superadmin).',
            'endpoint' => '/admin/locations',
            'usageLabel' => 'Lowongan',
            'hasDescription' => false,
            'items' => $items,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.locations.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:job_locations,name',
            'is_active' => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        JobLocation::create($validated);

        return ListReturnRedirect::to($request, 'admin.locations.index', '/admin/locations')
            ->with('success', 'Lokasi penempatan berhasil ditambahkan.');
    }

    public function edit(JobLocation $location)
    {
        return redirect()->route('admin.locations.index');
    }

    public function update(Request $request, JobLocation $location)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:job_locations,name,' . $location->id,
            'is_active' => 'boolean',
        ]);

        if ($location->name !== $validated['name']) {
            $validated['slug'] = Str::slug($validated['name']);
        }
        $validated['is_active'] = $request->boolean('is_active', true);

        $location->update($validated);

        return ListReturnRedirect::to($request, 'admin.locations.index', '/admin/locations')
            ->with('success', 'Lokasi penempatan berhasil diperbarui.');
    }

    public function destroy(Request $request, JobLocation $location)
    {
        if ($location->jobs()->count() > 0) {
            return back()->with('error', 'Lokasi tidak dapat dihapus karena masih digunakan pada lowongan.');
        }

        $location->delete();

        return ListReturnRedirect::to($request, 'admin.locations.index', '/admin/locations')
            ->with('success', 'Lokasi penempatan berhasil dihapus.');
    }
}
