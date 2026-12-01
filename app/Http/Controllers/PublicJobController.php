<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicJobController extends Controller
{
    public function home(): Response
    {
        Job::closeExpiredJobs();

        $jobs = Job::with(['company', 'location', 'category'])
            ->withCount('applications')
            ->active()
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate(9)
            ->through(fn (Job $job) => $this->formatJobCard($job));

        $stats = [
            'active_jobs' => Job::active()->count(),
            'total_seekers' => User::where('role', 'seeker')->count(),
            'categories_count' => JobCategory::count(),
        ];

        $categories = JobCategory::withCount(['jobs' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->take(8)
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Public/Home', [
            'jobs' => $jobs,
            'stats' => $stats,
            'categories' => $categories,
        ]);
    }

    public function index(Request $request): Response
    {
        Job::closeExpiredJobs();

        $query = Job::with(['company', 'location', 'category'])
            ->withCount('applications')
            ->active();

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhereHas('company', function ($q2) use ($keyword) {
                        $q2->where('company_name', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('location')) {
            $query->where('location_id', $request->location);
        }

        if ($request->filled('work_setting')) {
            $query->where('work_setting', $request->work_setting);
        }

        if ($request->filled('job_type')) {
            $query->where('job_type', $request->job_type);
        }

        $jobs = $query->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Job $job) => $this->formatJobCard($job));

        return Inertia::render('Public/Jobs/Index', [
            'jobs' => $jobs,
            'categories' => JobCategory::orderBy('name')->get(['id', 'name', 'slug']),
            'locations' => JobLocation::orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => $request->only(['keyword', 'category', 'location', 'work_setting', 'job_type']),
        ]);
    }

    public function show($job): Response
    {
        Job::closeExpiredJobs();

        $jobModel = Job::with(['company', 'category', 'location'])
            ->withCount('applications')
            ->where('slug', $job)
            ->orWhere('id', $job)
            ->firstOrFail();

        if (!$jobModel->isActive()) {
            abort(404);
        }

        $jobModel->increment('views');

        return Inertia::render('Public/Jobs/Show', [
            'job' => [
                ...$this->formatJobCard($jobModel),
                'description' => $jobModel->description,
                'requirements' => $jobModel->requirements,
                'responsibilities' => $jobModel->responsibilities,
                'benefits' => $jobModel->benefits ?? null,
                'education_level' => $jobModel->education_level,
                'experience_level' => $jobModel->experience_level,
                'vacancy' => $jobModel->vacancy,
                'views' => $jobModel->views,
                'department' => $jobModel->department ?? null,
                'share_url' => route('public.jobs.show', $jobModel->slug ?? $jobModel->id),
                'apply_url' => route('seeker.jobs.apply.form', $jobModel->id),
            ],
        ]);
    }

    private function formatJobCard(Job $job): array
    {
        $jobTypeMap = [
            'full_time' => 'Penuh Waktu',
            'part_time' => 'Paruh Waktu',
            'contract' => 'Kontrak',
            'internship' => 'Magang',
            'harian_lepas' => 'Harian Lepas',
        ];

        $workSettingMap = [
            'on_site' => 'On-Site',
            'hybrid' => 'Hybrid',
            'remote' => 'Remote',
        ];

        return [
            'id' => $job->id,
            'slug' => $job->slug,
            'title' => $job->title,
            'company_name' => $job->company?->company_name ?? config('app.name', 'HerbaTech'),
            'company_logo_url' => $job->company?->company_logo ? asset('storage/' . $job->company->company_logo) : null,
            'location_name' => $job->location?->name ?? ($job->is_remote ? 'Remote' : 'Indonesia'),
            'category_name' => $job->category?->name ?? 'Umum',
            'job_type' => $job->job_type,
            'job_type_label' => $jobTypeMap[$job->job_type] ?? ucwords(str_replace('_', ' ', (string) $job->job_type)),
            'work_setting' => $job->work_setting ?? ($job->is_remote ? 'remote' : 'on_site'),
            'work_setting_label' => $workSettingMap[$job->work_setting ?? ''] ?? ($job->is_remote ? 'Remote' : 'On-Site'),
            'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
            'is_featured' => (bool) $job->is_featured,
            'applications_count' => $job->applications_count ?? 0,
            'excerpt' => str($job->description)->stripTags()->limit(115)->toString(),
            'deadline_formatted' => $job->deadline ? $job->deadline->translatedFormat('d M Y') : null,
            'created_human' => $job->created_at?->diffForHumans(),
            'url' => route('public.jobs.show', $job->slug ?? $job->id),
        ];
    }
}
