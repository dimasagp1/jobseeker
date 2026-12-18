<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Services\ApplicationQuestionnaireFormatter;
use App\Support\ListReturnRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class JobController extends Controller
{
    public function index(Request $request): Response
    {
        Job::closeExpiredJobs();

        $query = Job::with(['company', 'category', 'location'])->withCount('applications');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $jobs = $query->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Job $job) => [
                'id' => $job->id,
                'slug' => $job->slug,
                'title' => $job->title,
                'department' => $job->department,
                'category_name' => $job->category?->name ?? '-',
                'location_name' => $job->location?->name ?? ($job->is_remote ? 'Remote' : '-'),
                'work_setting' => $job->work_setting ?? 'on_site',
                'job_type' => $job->job_type,
                'status' => $job->status,
                'is_featured' => (bool) $job->is_featured,
                'applications_count' => $job->applications_count ?? 0,
                'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
                'deadline_formatted' => $job->deadline ? $job->deadline->translatedFormat('d M Y') : '-',
                'public_url' => route('public.jobs.show', $job->slug ?? $job->id),
            ]);

        return Inertia::render('Admin/Jobs/Index', [
            'jobs' => $jobs,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Jobs/Form', [
            'job' => null,
            'defaultCompanyId' => Company::first()?->id,
            'categories' => JobCategory::active()->orderBy('name')->get(['id', 'name']),
            'locations' => JobLocation::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $companyId = $request->input('company_id') ?: Company::first()?->id;
        $request->merge(['company_id' => $companyId]);

        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'title' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'category_id' => 'required|exists:job_categories,id',
            'location_id' => 'required|exists:job_locations,id',
            'work_setting' => 'required|in:on_site,remote,hybrid',
            'description' => 'required|string',
            'requirements' => 'nullable|string',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',
            'salary_type' => 'required|in:monthly,yearly,hourly,project',
            'salary_currency' => 'required|string|max:3',
            'is_salary_visible' => 'boolean',
            'job_type' => 'required|in:full_time,part_time,contract,freelance,internship,harian_lepas',
            'experience_level' => 'required|string|max:255',
            'education_level' => 'nullable|in:sd,smp,sma,d3,s1,s2,s3',
            'deadline' => 'nullable|date',
            'vacancy' => 'required|integer|min:1',
            'is_featured' => 'boolean',
            'status' => 'required|in:draft,published,closed',
            'required_tests' => 'nullable|array',
            'required_tests.*' => 'in:kraepelin,msdt,papi,disc',
        ]);

        Job::create([
            'company_id' => $request->company_id,
            'title' => $request->title,
            'department' => $request->department,
            'work_setting' => $request->work_setting,
            'slug' => Str::slug($request->title) . '-' . time(),
            'category_id' => $request->category_id,
            'location_id' => $request->location_id,
            'description' => $request->description,
            'requirements' => $request->requirements,
            'responsibilities' => null,
            'salary_min' => $request->filled('salary_min') ? $request->salary_min : null,
            'salary_max' => $request->filled('salary_max') ? $request->salary_max : null,
            'salary_type' => $request->salary_type,
            'salary_currency' => $request->salary_currency,
            'is_salary_visible' => $request->boolean('is_salary_visible'),
            'job_type' => $request->job_type,
            'experience_level' => $request->experience_level,
            'education_level' => $request->education_level,
            'deadline' => $request->deadline,
            'vacancy' => $request->vacancy,
            'status' => $request->status,
            'is_featured' => $request->boolean('is_featured'),
            'is_remote' => in_array($request->work_setting, ['remote', 'hybrid'], true),
            'required_tests' => $request->input('required_tests', []),
        ]);

        return ListReturnRedirect::to($request, 'admin.jobs.index', '/admin/jobs')
            ->with('success', 'Lowongan pekerjaan berhasil dibuat.');
    }

    public function show(Request $request, Job $job): Response
    {
        abort_unless($request->user()?->isAnyAdmin(), 403);

        $job->load(['company', 'category', 'location'])->loadCount('applications');

        $relations = ['user'];
        if (Schema::hasTable('kraepelin_tests')) {
            $relations[] = 'kraepelinTest';
        }
        if (Schema::hasTable('psychological_test_results')) {
            $relations[] = 'psychologicalResults';
        }

        $appQuery = $job->applications()->with($relations);
        if (Schema::hasTable('job_application_references')) {
            $appQuery->withCount('references');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $appQuery->whereHas('user', fn ($uq) => $uq
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        if ($request->filled('status')) {
            $appQuery->where('status', $request->status);
        }

        $applications = $appQuery->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(function (JobApplication $app) {
                $psy = $app->relationLoaded('psychologicalResults') ? $app->psychologicalResults : collect();
                $hasKraepelin = $app->relationLoaded('kraepelinTest') && $app->kraepelinTest && $app->kraepelinTest->completed_at;
                $hasDisc = $psy->contains(fn ($r) => strtolower(trim($r->test_type)) === 'disc' && strtolower(trim($r->status)) === 'completed');
                $hasMsdt = $psy->contains(fn ($r) => strtolower(trim($r->test_type)) === 'msdt' && strtolower(trim($r->status)) === 'completed');
                $hasPapi = $psy->contains(fn ($r) => strtolower(trim($r->test_type)) === 'papi' && strtolower(trim($r->status)) === 'completed');

                return [
                    'id' => $app->id,
                    'candidate_name' => $app->user?->name ?? 'Kandidat',
                    'candidate_email' => $app->user?->email ?? '-',
                    'candidate_avatar_url' => $app->user?->avatar ? asset('storage/' . $app->user->avatar) : null,
                    'status' => $app->status,
                    'status_label' => $app->status_label ?? ucfirst(str_replace('_', ' ', (string) $app->status)),
                    'has_cv' => (bool) $app->cv_path,
                    'cv_url' => $app->cv_path ? asset('storage/' . $app->cv_path) : null,
                    'cv_is_pdf' => $app->cv_path ? str_ends_with(strtolower($app->cv_path), '.pdf') : false,
                    'download_cv_url' => $app->cv_path ? route('admin.applications.download-cv', $app->id) : null,
                    'has_cover_letter_file' => (bool) $app->cover_letter_path,
                    'cover_letter_url' => $app->cover_letter_path ? asset('storage/' . $app->cover_letter_path) : null,
                    'cover_letter_is_pdf' => $app->cover_letter_path ? str_ends_with(strtolower($app->cover_letter_path), '.pdf') : false,
                    'download_cover_letter_url' => $app->cover_letter_path ? route('admin.applications.download-cover-letter', $app->id) : null,
                    'cover_letter' => $app->cover_letter,
                    'questionnaire' => ApplicationQuestionnaireFormatter::summarize($app->answers),
                    'references_count' => (int) ($app->references_count ?? 0),
                    'tests' => [
                        'kra' => (bool) $hasKraepelin,
                        'disc' => (bool) $hasDisc,
                        'msdt' => (bool) $hasMsdt,
                        'papi' => (bool) $hasPapi,
                    ],
                    'show_url' => route('admin.applications.show', $app->id),
                    'created_formatted' => $app->created_at?->translatedFormat('d M Y, H:i'),
                ];
            });

        return Inertia::render('Admin/Jobs/Show', [
            'job' => [
                'id' => $job->id,
                'slug' => $job->slug,
                'title' => $job->title,
                'department' => $job->department,
                'category_name' => $job->category?->name ?? '-',
                'location_name' => $job->location?->name ?? '-',
                'work_setting' => $job->work_setting ?? 'on_site',
                'job_type' => $job->job_type,
                'status' => $job->status,
                'description' => $job->description,
                'requirements' => $job->requirements,
                'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
                'education_level' => $job->education_level,
                'experience_level' => $job->experience_level,
                'vacancy' => $job->vacancy,
                'deadline_formatted' => $job->deadline ? $job->deadline->translatedFormat('d M Y') : '-',
                'applications_count' => $job->applications_count ?? 0,
                'required_tests' => $job->required_tests ?? [],
                'public_url' => route('public.jobs.show', $job->slug ?? $job->id),
            ],
            'applications' => $applications,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function edit(Job $job): Response
    {
        return Inertia::render('Admin/Jobs/Form', [
            'job' => [
                'id' => $job->id,
                'company_id' => $job->company_id,
                'title' => $job->title,
                'department' => $job->department ?? '',
                'category_id' => $job->category_id,
                'location_id' => $job->location_id,
                'work_setting' => $job->work_setting ?? 'on_site',
                'description' => $job->description ?? '',
                'requirements' => $job->requirements ?? '',
                'salary_min' => $job->salary_min ?? '',
                'salary_max' => $job->salary_max ?? '',
                'salary_type' => $job->salary_type ?? 'monthly',
                'salary_currency' => $job->salary_currency ?? 'IDR',
                'is_salary_visible' => (bool) $job->is_salary_visible,
                'job_type' => $job->job_type ?? 'full_time',
                'experience_level' => (string) ($job->experience_level ?? '1'),
                'education_level' => $job->education_level ?? '',
                'deadline' => $job->deadline ? $job->deadline->format('Y-m-d') : '',
                'vacancy' => $job->vacancy ?? 1,
                'is_featured' => (bool) $job->is_featured,
                'status' => $job->status ?? 'published',
                'required_tests' => is_array($job->required_tests) ? $job->required_tests : [],
            ],
            'defaultCompanyId' => $job->company_id ?: Company::first()?->id,
            'categories' => JobCategory::active()->orderBy('name')->get(['id', 'name']),
            'locations' => JobLocation::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Job $job)
    {
        $companyId = $request->input('company_id') ?: ($job->company_id ?: Company::first()?->id);
        $request->merge(['company_id' => $companyId]);

        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'title' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'category_id' => 'required|exists:job_categories,id',
            'location_id' => 'required|exists:job_locations,id',
            'work_setting' => 'required|in:on_site,remote,hybrid',
            'description' => 'required|string',
            'requirements' => 'nullable|string',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',
            'salary_type' => 'required|in:monthly,yearly,hourly,project',
            'salary_currency' => 'required|string|max:3',
            'is_salary_visible' => 'boolean',
            'job_type' => 'required|in:full_time,part_time,contract,freelance,internship,harian_lepas',
            'experience_level' => 'required|string|max:255',
            'education_level' => 'nullable|in:sd,smp,sma,d3,s1,s2,s3',
            'deadline' => 'nullable|date',
            'vacancy' => 'required|integer|min:1',
            'is_featured' => 'boolean',
            'status' => 'required|in:draft,published,closed,expired',
            'required_tests' => 'nullable|array',
            'required_tests.*' => 'in:kraepelin,msdt,papi,disc',
        ]);

        $data = [
            'company_id' => $request->company_id,
            'title' => $request->title,
            'department' => $request->department,
            'category_id' => $request->category_id,
            'location_id' => $request->location_id,
            'work_setting' => $request->work_setting,
            'description' => $request->description,
            'requirements' => $request->requirements,
            'salary_min' => $request->filled('salary_min') ? $request->salary_min : null,
            'salary_max' => $request->filled('salary_max') ? $request->salary_max : null,
            'salary_type' => $request->salary_type,
            'salary_currency' => $request->salary_currency,
            'is_salary_visible' => $request->boolean('is_salary_visible'),
            'job_type' => $request->job_type,
            'experience_level' => $request->experience_level,
            'education_level' => $request->education_level,
            'deadline' => $request->deadline,
            'vacancy' => $request->vacancy,
            'is_featured' => $request->boolean('is_featured'),
            'is_remote' => in_array($request->work_setting, ['remote', 'hybrid'], true),
            'status' => $request->status,
            'required_tests' => $request->input('required_tests', []),
        ];

        if ($job->title !== $request->title) {
            $data['slug'] = Str::slug($request->title) . '-' . time();
        }

        $job->update($data);

        return ListReturnRedirect::to($request, 'admin.jobs.index', '/admin/jobs')
            ->with('success', 'Data lowongan berhasil diperbarui.');
    }

    public function destroy(Request $request, Job $job)
    {
        $job->delete();
        return ListReturnRedirect::to($request, 'admin.jobs.index', '/admin/jobs')
            ->with('success', 'Lowongan pekerjaan berhasil dihapus.');
    }

    public function approve(Job $job)
    {
        $job->update(['status' => 'published']);
        return back()->with('success', 'Lowongan berhasil ditayangkan.');
    }

    public function reject(Job $job)
    {
        $job->update(['status' => 'closed']);
        return back()->with('success', 'Lowongan telah ditutup.');
    }
}
