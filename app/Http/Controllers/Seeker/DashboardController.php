<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();
        $profile = $user->seekerProfile;
        if ($profile) {
            $profile->loadMissing(['experiences', 'educations']);
        }

        $recentApplications = $user->applications()
            ->recruitment()
            ->with(['job.company', 'job.location'])
            ->latest()
            ->take(5)
            ->get();

        $testInvitation = $user->applications()
            ->with(['job'])
            ->whereIn('status', [JobApplication::STATUS_TEST_INVITED, JobApplication::STATUS_TEST_IN_PROGRESS])
            ->where('test_access_enabled', true)
            ->latest()
            ->get()
            ->first(fn (JobApplication $app) => $app->isTestAccessOpen());

        $profileScore = 0;
        if ($user->avatar) $profileScore += 25;
        if ($profile?->summary) $profileScore += 25;
        if ($profile?->resume_path) $profileScore += 25;
        if ($profile && ($profile->experiences->count() > 0 || $profile->educations->count() > 0)) {
            $profileScore += 25;
        }

        $featuredJobs = Job::with(['company', 'location', 'category'])
            ->published()
            ->where('is_featured', true)
            ->latest()
            ->take(4)
            ->get()
            ->map(fn (Job $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'location_name' => $job->location?->name ?? ($job->is_remote ? 'Remote' : '-'),
                'category_name' => $job->category?->name ?? 'Umum',
                'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
                'work_setting' => $job->work_setting ?? 'on_site',
            ]);

        return Inertia::render('Seeker/Dashboard', [
            'metrics' => [
                'totalApplications' => $user->applications()->recruitment()->count(),
                'pendingApplications' => $user->applications()->recruitment()->where('status', 'pending')->count(),
                'shortlistedApplications' => $user->applications()
                    ->recruitment()
                    ->whereIn('status', ['shortlisted', 'test_invited', 'test_in_progress', 'interview'])
                    ->count(),
                'acceptedApplications' => $user->applications()->recruitment()->where('status', 'accepted')->count(),
                'savedJobs' => $user->savedJobs()->count(),
                'profileScore' => $profileScore,
                'profileCompleteness' => $profileScore,
            ],
            'testInvitation' => $testInvitation ? [
                'id' => $testInvitation->id,
                'status' => $testInvitation->status,
                'is_internal_assessment' => $testInvitation->isInternalAssessment(),
                'job_title' => $testInvitation->display_title,
                'expires_formatted' => $testInvitation->test_expires_at?->translatedFormat('d M Y, H:i'),
                'target_url' => $testInvitation->isInternalAssessment()
                    ? route('seeker.assessments.index')
                    : route('seeker.applications.show', $testInvitation->id),
            ] : null,
            'recentApplications' => $recentApplications->map(fn ($app) => [
                'id' => $app->id,
                'job_title' => $app->job?->title ?? 'Lowongan Dihapus',
                'location' => $app->job?->location?->name ?? '-',
                'status' => $app->status,
                'status_label' => $app->status_label ?? ucfirst(str_replace('_', ' ', (string) $app->status)),
                'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                'created_human' => $app->created_at?->diffForHumans(),
            ]),
            'featuredJobs' => $featuredJobs,
        ]);
    }
}
