<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CandidateProfileFormatter;
use App\Support\ListReturnRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::withCount('applications')->with('seekerProfile');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'avatar_url' => $u->avatar ? asset('storage/' . $u->avatar) : null,
                'role' => $u->role,
                'is_internal_employee' => (bool) $u->is_internal_employee,
                'is_active' => (bool) $u->is_active,
                'applications_count' => $u->applications_count ?? 0,
                'phone' => $u->seekerProfile?->phone,
                'city' => $u->seekerProfile?->home_location_details ?: $u->seekerProfile?->city,
                'created_formatted' => $u->created_at?->translatedFormat('d M Y'),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => $request->only(['search', 'role']),
            'counts' => [
                'all' => User::count(),
                'superadmin' => User::where('role', 'superadmin')->count(),
                'admin' => User::where('role', 'admin')->count(),
                'seeker' => User::where('role', 'seeker')->count(),
            ],
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.users.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:superadmin,admin,seeker',
            'is_internal_employee' => 'nullable|boolean',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_internal_employee' => $request->role === 'seeker' && $request->boolean('is_internal_employee'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return ListReturnRedirect::to($request, 'admin.users.index', '/admin/users')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        if ($user->role === 'seeker') {
            $user->load([
                'seekerProfile.experiences',
                'seekerProfile.educations',
                'seekerProfile.skills',
                'applications' => fn ($q) => $q->with(['job' => fn ($jq) => $jq->withTrashed()])->latest()->take(10),
            ]);

            $formatted = CandidateProfileFormatter::format($user);

            return Inertia::render('Admin/Users/Show', [
                'candidate' => array_merge($formatted, [
                    'is_active' => (bool) $user->is_active,
                    'created_formatted' => $user->created_at?->translatedFormat('d M Y'),
                    'applications' => $user->applications->map(fn ($app) => [
                        'id' => $app->id,
                        'job_title' => $app->job?->title ?? 'Lowongan Dihapus',
                        'status' => $app->status,
                        'status_label' => $app->status_label ?? ucfirst(str_replace('_', ' ', (string) $app->status)),
                        'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                    ])->values()->all(),
                ]),
            ]);
        }

        return back()->with('error', 'Detail portofolio hanya tersedia untuk role Pelamar (Seeker).');
    }

    public function edit(User $user)
    {
        return redirect()->route('admin.users.index');
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|in:superadmin,admin,seeker',
            'is_internal_employee' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'is_internal_employee' => $request->role === 'seeker' ? $request->boolean('is_internal_employee', $user->is_internal_employee) : false,
            'is_active' => $request->boolean('is_active', $user->is_active),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return ListReturnRedirect::to($request, 'admin.users.index', '/admin/users')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        if ($user->seekerProfile && $user->seekerProfile->resume_path) {
            if (Storage::disk('public')->exists($user->seekerProfile->resume_path)) {
                Storage::disk('public')->delete($user->seekerProfile->resume_path);
            }
        }

        $user->delete();

        return ListReturnRedirect::to($request, 'admin.users.index', '/admin/users')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status pengguna berhasil {$status}.");
    }
}
