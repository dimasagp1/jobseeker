<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\KraepelinTest;
use App\Models\SeekerProfile;
use App\Models\User;
use App\Support\ListReturnRedirect;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeAssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $relations = ['user'];
        if (Schema::hasTable('kraepelin_tests')) {
            $relations[] = 'kraepelinTest';
        }
        if (Schema::hasTable('psychological_test_results')) {
            $relations[] = 'psychologicalResults';
        }

        $query = JobApplication::internalAssessment()->with($relations);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('assessment_title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('state')) {
            match ($request->state) {
                'open' => $query->where('test_access_enabled', true)
                    ->whereIn('status', [JobApplication::STATUS_TEST_INVITED, JobApplication::STATUS_TEST_IN_PROGRESS])
                    ->where(fn ($q) => $q->whereNull('test_expires_at')->orWhere('test_expires_at', '>=', now())),
                'locked' => $query->where('test_access_enabled', false),
                'completed' => $query->where('status', JobApplication::STATUS_TEST_COMPLETED),
                'expired' => $query->whereNotNull('test_expires_at')
                    ->where('test_expires_at', '<', now())
                    ->where('status', '!=', JobApplication::STATUS_TEST_COMPLETED),
                default => null,
            };
        }

        $assessments = $query->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(function (JobApplication $app) {
                $psy = $app->relationLoaded('psychologicalResults') ? $app->psychologicalResults : collect();
                $required = $app->getEffectiveRequiredTests();
                $hasKraepelin = $app->relationLoaded('kraepelinTest') && $app->kraepelinTest && $app->kraepelinTest->completed_at;
                $hasDisc = $psy->contains(fn ($r) => strtolower(trim($r->test_type)) === 'disc' && strtolower(trim($r->status)) === 'completed');
                $hasMsdt = $psy->contains(fn ($r) => strtolower(trim($r->test_type)) === 'msdt' && strtolower(trim($r->status)) === 'completed');
                $hasPapi = $psy->contains(fn ($r) => strtolower(trim($r->test_type)) === 'papi' && strtolower(trim($r->status)) === 'completed');

                $doneMap = [
                    'kraepelin' => (bool) $hasKraepelin,
                    'disc' => (bool) $hasDisc,
                    'msdt' => (bool) $hasMsdt,
                    'papi' => (bool) $hasPapi,
                ];

                $completedCount = collect($required)->filter(fn ($m) => $doneMap[$m] ?? false)->count();

                return [
                    'id' => $app->id,
                    'user_id' => $app->user_id,
                    'employee_name' => $app->user?->name ?? 'Karyawan',
                    'employee_email' => $app->user?->email ?? '-',
                    'employee_avatar_url' => $app->user?->avatar ? asset('storage/' . $app->user->avatar) : null,
                    'is_internal_employee' => (bool) $app->user?->is_internal_employee,
                    'assessment_title' => $app->display_title,
                    'status' => $app->status,
                    'status_label' => $app->status_label,
                    'required_tests' => $required,
                    'tests' => $doneMap,
                    'completed_count' => $completedCount,
                    'total_required' => count($required),
                    'test_access_enabled' => (bool) $app->test_access_enabled,
                    'is_access_open' => $app->isTestAccessOpen(),
                    'is_expired' => $app->isTestExpired(),
                    'test_expires_at' => $app->test_expires_at?->format('Y-m-d\TH:i'),
                    'test_expires_formatted' => $app->test_expires_at?->translatedFormat('d M Y, H:i'),
                    'notes' => $app->notes ?? '',
                    'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                ];
            });

        $baseQuery = JobApplication::internalAssessment();
        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)
                ->where('test_access_enabled', true)
                ->whereIn('status', [JobApplication::STATUS_TEST_INVITED, JobApplication::STATUS_TEST_IN_PROGRESS])
                ->where(fn ($q) => $q->whereNull('test_expires_at')->orWhere('test_expires_at', '>=', now()))
                ->count(),
            'completed' => (clone $baseQuery)->where('status', JobApplication::STATUS_TEST_COMPLETED)->count(),
            'locked' => (clone $baseQuery)->where('test_access_enabled', false)->count(),
        ];

        $existingUsers = User::where('role', 'seeker')
            ->where('is_active', true)
            ->with('seekerProfile:user_id,phone,current_job')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'is_internal_employee'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'is_internal_employee' => (bool) $u->is_internal_employee,
                'phone' => $u->seekerProfile?->phone,
                'current_job' => $u->seekerProfile?->current_job,
            ])
            ->values();

        return Inertia::render('Admin/Assessments/Index', [
            'assessments' => $assessments,
            'metrics' => $metrics,
            'existingUsers' => $existingUsers,
            'filters' => $request->only(['search', 'state']),
            'createdCredentials' => $request->session()->get('created_credentials'),
        ]);
    }

    public function store(Request $request)
    {
        $mode = $request->input('mode', 'existing');

        $rules = [
            'mode' => ['required', Rule::in(['existing', 'new'])],
            'assessment_title' => ['required', 'string', 'max:255'],
            'required_tests' => ['required', 'array', 'min:1'],
            'required_tests.*' => ['required', 'string', Rule::in(JobApplication::ALL_TEST_MODULES)],
            'test_expires_at' => ['nullable', 'date'],
            'test_access_enabled' => ['nullable', 'boolean'],
            'is_internal_employee' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($mode === 'new') {
            $rules['name'] = ['required', 'string', 'max:255'];
            $rules['email'] = ['required', 'string', 'email', 'max:255', 'unique:users,email'];
            $rules['password'] = ['required', 'string', 'min:6', 'max:100'];
            $rules['phone'] = ['nullable', 'string', 'max:25'];
            $rules['current_job'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['user_id'] = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'seeker'),
            ];
        }

        $validated = $request->validate($rules, [
            'user_id.required' => 'Pilih akun karyawan yang akan diberi akses psikotes.',
            'assessment_title.required' => 'Judul / tujuan asesmen wajib diisi.',
            'required_tests.required' => 'Pilih minimal satu modul psikotes.',
            'required_tests.min' => 'Pilih minimal satu modul psikotes.',
            'name.required' => 'Nama lengkap karyawan wajib diisi.',
            'email.required' => 'Email karyawan wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar. Gunakan tab "Akun Terdaftar".',
            'password.required' => 'Password awal wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $modules = array_values(array_unique($validated['required_tests']));
        $expiresAt = !empty($validated['test_expires_at']) ? Carbon::parse($validated['test_expires_at']) : null;
        $accessEnabled = $request->has('test_access_enabled') ? $request->boolean('test_access_enabled') : true;
        $hasInternalFlag = $request->has('is_internal_employee');
        $isInternalFlag = $request->boolean('is_internal_employee', $mode === 'new');

        $createdCredentials = null;

        DB::transaction(function () use ($mode, $validated, $modules, $expiresAt, $accessEnabled, $hasInternalFlag, $isInternalFlag, &$createdCredentials) {
            if ($mode === 'new') {
                $user = User::create([
                    'name' => trim($validated['name']),
                    'email' => strtolower(trim($validated['email'])),
                    'password' => Hash::make($validated['password']),
                    'role' => 'seeker',
                    'is_internal_employee' => $isInternalFlag,
                    'is_active' => true,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();

                SeekerProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'phone' => !empty($validated['phone']) ? trim($validated['phone']) : null,
                        'current_job' => !empty($validated['current_job']) ? trim($validated['current_job']) : null,
                        'is_public' => false,
                    ]
                );

                $createdCredentials = [
                    'name' => $user->name,
                    'email' => $user->email,
                    'password' => $validated['password'],
                    'assessment_title' => trim($validated['assessment_title']),
                    'modules' => $modules,
                    'expires_formatted' => $expiresAt?->translatedFormat('d M Y, H:i'),
                    'login_url' => route('login'),
                ];
            } else {
                $user = User::findOrFail($validated['user_id']);
                if ($hasInternalFlag && (bool) $user->is_internal_employee !== $isInternalFlag) {
                    $user->update(['is_internal_employee' => $isInternalFlag]);
                }
            }

            JobApplication::create([
                'job_id' => null,
                'user_id' => $user->id,
                'application_type' => JobApplication::TYPE_INTERNAL_ASSESSMENT,
                'assessment_title' => trim($validated['assessment_title']),
                'required_tests' => $modules,
                'cv_path' => null,
                'status' => JobApplication::STATUS_TEST_INVITED,
                'test_access_enabled' => $accessEnabled,
                'test_expires_at' => $expiresAt,
                'notes' => !empty($validated['notes']) ? trim($validated['notes']) : null,
            ]);
        });

        $redirect = ListReturnRedirect::to($request, 'admin.assessments.index', '/admin/assessments')
            ->with('success', $mode === 'new'
                ? 'Akun karyawan berhasil dibuat dan akses psikotes telah dibuka.'
                : 'Akses psikotes karyawan berhasil dibuka.');

        if ($createdCredentials !== null) {
            $redirect->with('created_credentials', $createdCredentials);
        }

        return $redirect;
    }

    public function update(Request $request, JobApplication $application)
    {
        abort_unless($application->isInternalAssessment(), 404);

        $validated = $request->validate([
            'assessment_title' => ['required', 'string', 'max:255'],
            'required_tests' => ['required', 'array', 'min:1'],
            'required_tests.*' => ['required', 'string', Rule::in(JobApplication::ALL_TEST_MODULES)],
            'test_expires_at' => ['nullable', 'date'],
            'test_access_enabled' => ['nullable', 'boolean'],
            'is_internal_employee' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $modules = array_values(array_unique($validated['required_tests']));
        $expiresAt = !empty($validated['test_expires_at']) ? Carbon::parse($validated['test_expires_at']) : null;
        $accessEnabled = $request->has('test_access_enabled')
            ? $request->boolean('test_access_enabled')
            : (bool) $application->test_access_enabled;

        $application->update([
            'assessment_title' => trim($validated['assessment_title']),
            'required_tests' => $modules,
            'test_expires_at' => $expiresAt,
            'test_access_enabled' => $accessEnabled,
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : $application->notes,
        ]);

        // Sinkronkan status bila modul berubah
        $application->refresh();
        if ($application->allTestsCompleted()) {
            $application->update(['status' => JobApplication::STATUS_TEST_COMPLETED]);
        } elseif ($application->status === JobApplication::STATUS_TEST_COMPLETED) {
            $hasAny = $application->kraepelinTest()->exists() || $application->psychologicalResults()->exists();
            $application->update([
                'status' => $hasAny ? JobApplication::STATUS_TEST_IN_PROGRESS : JobApplication::STATUS_TEST_INVITED,
            ]);
        }

        return back()->with('success', 'Pengaturan sesi psikotes karyawan berhasil diperbarui.');
    }

    public function toggleAccess(JobApplication $application)
    {
        $newState = !((bool) $application->test_access_enabled);
        $application->update(['test_access_enabled' => $newState]);

        return back()->with('success', $newState
            ? 'Akses psikotes berhasil DIBUKA kembali.'
            : 'Akses psikotes berhasil DIKUNCI.');
    }

    public function resetTests(Request $request, JobApplication $application)
    {
        $validated = $request->validate([
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => ['required', 'string', Rule::in(JobApplication::ALL_TEST_MODULES)],
        ], [
            'modules.required' => 'Pilih minimal satu modul untuk direset.',
        ]);

        $modules = array_values(array_unique($validated['modules']));

        DB::transaction(function () use ($application, $modules) {
            if (in_array('kraepelin', $modules, true) && Schema::hasTable('kraepelin_tests')) {
                KraepelinTest::where('job_application_id', $application->id)->delete();
            }

            $psyModules = array_values(array_diff($modules, ['kraepelin']));
            if (!empty($psyModules) && Schema::hasTable('psychological_test_results')) {
                $application->psychologicalResults()
                    ->whereIn('test_type', $psyModules)
                    ->delete();
            }

            $remainingProgress = (Schema::hasTable('kraepelin_tests') && KraepelinTest::where('job_application_id', $application->id)->exists())
                || (Schema::hasTable('psychological_test_results') && $application->psychologicalResults()->exists());

            $application->update([
                'status' => $remainingProgress
                    ? JobApplication::STATUS_TEST_IN_PROGRESS
                    : JobApplication::STATUS_TEST_INVITED,
                'test_access_enabled' => true,
            ]);
        });

        return back()->with('success', 'Modul psikotes yang dipilih berhasil direset dan dibuka kembali untuk tes ulang.');
    }

    public function destroy(Request $request, JobApplication $application)
    {
        abort_unless($application->isInternalAssessment(), 404);

        if (Schema::hasTable('kraepelin_tests')) {
            KraepelinTest::where('job_application_id', $application->id)->delete();
        }
        if (Schema::hasTable('psychological_test_results')) {
            $application->psychologicalResults()->delete();
        }

        $application->delete();

        return ListReturnRedirect::to($request, 'admin.assessments.index', '/admin/assessments')
            ->with('success', 'Sesi psikotes karyawan berhasil dihapus.');
    }
}
