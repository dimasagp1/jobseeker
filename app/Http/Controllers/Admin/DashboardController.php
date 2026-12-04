<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        Job::closeExpiredJobs();

        $today = now()->toDateString();

        $recentJobs = Job::with(['location', 'category'])
            ->withCount('applications')
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (Job $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'department' => $job->department ?? $job->category?->name ?? 'Umum',
                'location' => $job->location?->name ?? ($job->is_remote ? 'Remote' : '-'),
                'job_type' => $job->job_type,
                'status' => $job->status,
                'applications_count' => $job->applications_count ?? 0,
                'created_human' => $job->created_at?->diffForHumans(),
            ]);

        $recentApplications = JobApplication::recruitment()
            ->with(['job' => fn ($q) => $q->withTrashed(), 'user'])
            ->latest()
            ->take(6)
            ->get()
            ->map(fn (JobApplication $app) => [
                'id' => $app->id,
                'candidate_name' => $app->user?->name ?? 'Kandidat',
                'candidate_email' => $app->user?->email ?? '-',
                'candidate_avatar_url' => $app->user?->avatar ? asset('storage/' . $app->user->avatar) : null,
                'job_title' => $app->display_title,
                'status' => $app->status,
                'status_label' => $app->status_label ?? ucfirst(str_replace('_', ' ', (string) $app->status)),
                'created_human' => $app->created_at?->diffForHumans(),
            ]);

        $funnel = [
            ['label' => 'Pending', 'count' => JobApplication::recruitment()->where('status', 'pending')->count()],
            ['label' => 'Review', 'count' => JobApplication::recruitment()->where('status', 'reviewed')->count()],
            ['label' => 'Psikotes', 'count' => JobApplication::recruitment()->whereIn('status', ['test_invited', 'test_in_progress', 'test_completed'])->count()],
            ['label' => 'Shortlist / Interview', 'count' => JobApplication::recruitment()->whereIn('status', ['shortlisted', 'interview'])->count()],
            ['label' => 'Diterima', 'count' => JobApplication::recruitment()->where('status', 'accepted')->count()],
        ];

        $monthlyApps = JobApplication::recruitment()
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"),
                DB::raw('count(*) as total')
            )
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => [
                'totalSeekers' => User::where('role', 'seeker')->count(),
                'totalStaff' => User::whereIn('role', ['superadmin', 'admin'])->count(),
                'totalJobs' => Job::count(),
                'activeJobs' => Job::where('status', 'published')->count(),
                'draftJobs' => Job::where('status', 'draft')->count(),
                'totalApplications' => JobApplication::recruitment()->count(),
                'pendingApplications' => JobApplication::recruitment()->where('status', 'pending')->count(),
                'newUsersToday' => User::whereDate('created_at', $today)->count(),
                'newJobsToday' => Job::whereDate('created_at', $today)->count(),
                'newAppsToday' => JobApplication::recruitment()->whereDate('created_at', $today)->count(),
            ],
            'recentJobs' => $recentJobs,
            'recentApplications' => $recentApplications,
            'funnel' => $funnel,
            'monthlyApps' => $monthlyApps,
        ]);
    }

    public function statistics(Request $request)
    {
        return response()->json([
            'jobs' => Job::count(),
            'applications' => JobApplication::recruitment()->count(),
            'users' => User::count(),
        ]);
    }
}
