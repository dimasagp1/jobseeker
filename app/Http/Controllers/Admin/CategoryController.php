<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobCategory;
use App\Support\ListReturnRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $query = JobCategory::withCount('jobs');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $items = $query->latest()->paginate(12)->withQueryString()->through(fn ($cat) => [
            'id' => $cat->id,
            'name' => $cat->name,
            'slug' => $cat->slug,
            'description' => $cat->description,
            'is_active' => (bool) $cat->is_active,
            'usage_count' => $cat->jobs_count ?? 0,
        ]);

        return Inertia::render('Admin/Master/CrudIndex', [
            'title' => 'Kategori Pekerjaan',
            'subtitle' => 'Master bidang pekerjaan (eksklusif Superadmin).',
            'endpoint' => '/admin/categories',
            'usageLabel' => 'Lowongan',
            'hasDescription' => true,
            'items' => $items,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.categories.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:job_categories,name',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        JobCategory::create($validated);

        return ListReturnRedirect::to($request, 'admin.categories.index', '/admin/categories')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(JobCategory $category)
    {
        return redirect()->route('admin.categories.index');
    }

    public function update(Request $request, JobCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:job_categories,name,' . $category->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($category->name !== $validated['name']) {
            $validated['slug'] = Str::slug($validated['name']);
        }
        $validated['is_active'] = $request->boolean('is_active', true);

        $category->update($validated);

        return ListReturnRedirect::to($request, 'admin.categories.index', '/admin/categories')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Request $request, JobCategory $category)
    {
        if ($category->jobs()->count() > 0) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan pada lowongan.');
        }

        $category->delete();

        return ListReturnRedirect::to($request, 'admin.categories.index', '/admin/categories')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
