<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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

        $isInternalEmployee = $user->isInternalEmployee();

        $testInvitation = $user->applications()
            ->with(['job'])
            ->whereIn('status', [JobApplication::STATUS_TEST_INVITED, JobApplication::STATUS_TEST_IN_PROGRESS])
            ->where('test_access_enabled', true)
            ->latest()
            ->get()
            ->first(fn (JobApplication $app) => $app->isTestAccessOpen());

        if ($isInternalEmployee) {
            $profileScore = 0;
            if ($user->avatar) $profileScore += 25;
            if ($profile?->summary) $profileScore += 25;
            if ($profile?->phone && ($profile->address || $profile->home_location_details)) $profileScore += 25;
            if ($profile && ($profile->current_job || $profile->experiences->count() > 0 || $profile->educations->count() > 0)) {
                $profileScore += 25;
            }

            $relations = [];
            if (Schema::hasTable('kraepelin_tests')) {
                $relations[] = 'kraepelinTest';
            }
            if (Schema::hasTable('psychological_test_results')) {
                $relations[] = 'psychologicalResults';
            }

            $shortLabels = [
                'kraepelin' => 'KRA',
                'disc' => 'DISC',
                'msdt' => 'MSDT',
                'papi' => 'PAPI',
            ];

            $internalModels = $user->applications()
                ->internalAssessment()
                ->with($relations)
                ->latest()
                ->get();

            $modulesCompleted = 0;
            $modulesTotal = 0;
            $openSessions = 0;
            $lockedSessions = 0;
            $completedSessions = 0;

            $internalSessions = $internalModels->map(function (JobApplication $app) use (
                $shortLabels,
                &$modulesCompleted,
                &$modulesTotal,
                &$openSessions,
                &$lockedSessions,
                &$completedSessions
            ) {
                $modules = $app->buildAssessmentModules();
                $done = collect($modules)->where('completed', true)->count();
                $total = count($modules);

                $modulesCompleted += $done;
                $modulesTotal += $total;

                if ($app->status === JobApplication::STATUS_TEST_COMPLETED) {
                    $completedSessions++;
                } elseif ($app->isTestAccessOpen()) {
                    $openSessions++;
                } elseif (!$app->test_access_enabled) {
                    $lockedSessions++;
                }

                return [
                    'id' => $app->id,
                    'code' => 'PSY-' . str_pad((string) $app->id, 5, '0', STR_PAD_LEFT),
                    'title' => $app->display_title,
                    'status' => $app->status,
                    'status_label' => $app->status_label,
                    'test_access_enabled' => (bool) $app->test_access_enabled,
                    'is_access_open' => $app->isTestAccessOpen(),
                    'is_expired' => $app->isTestExpired(),
                    'blocked_reason' => $app->getTestAccessBlockedReason(),
                    'test_expires_formatted' => $app->test_expires_at?->translatedFormat('d M Y, H:i'),
                    'notes' => $app->notes,
                    'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                    'completed_count' => $done,
                    'total_modules' => $total,
                    'modules' => collect($modules)->map(fn ($m) => [
                        'key' => $m['key'],
                        'short' => $shortLabels[$m['key']] ?? strtoupper($m['key']),
                        'name' => $m['name'],
                        'completed' => (bool) $m['completed'],
                    ])->values()->all(),
                ];
            })->values();

            $blockedNotice = !$testInvitation
                ? $internalSessions->first(fn ($s) => $s['status'] !== JobApplication::STATUS_TEST_COMPLETED && !$s['is_access_open'])
                : null;

            return Inertia::render('Seeker/Dashboard', [
                'isInternalEmployee' => true,
                'metrics' => [
                    'totalApplications' => 0,
                    'pendingApplications' => 0,
                    'shortlistedApplications' => $openSessions,
                    'acceptedApplications' => 0,
                    'savedJobs' => 0,
                    'profileScore' => $profileScore,
                    'profileCompleteness' => $profileScore,
                ],
                'internalSummary' => [
                    'openSessions' => $openSessions,
                    'lockedSessions' => $lockedSessions,
                    'completedSessions' => $completedSessions,
                    'totalSessions' => $internalSessions->count(),
                    'modulesCompleted' => $modulesCompleted,
                    'modulesTotal' => $modulesTotal,
                    'currentJob' => $profile?->current_job,
                    'phone' => $profile?->phone,
                    'domicile' => $profile?->home_location_details ?: $profile?->city,
                ],
                'internalSessions' => $internalSessions,
                'blockedSession' => $blockedNotice,
                'testInvitation' => $testInvitation ? [
                    'id' => $testInvitation->id,
                    'status' => $testInvitation->status,
                    'is_internal_assessment' => true,
                    'job_title' => $testInvitation->display_title,
                    'expires_formatted' => $testInvitation->test_expires_at?->translatedFormat('d M Y, H:i'),
                    'target_url' => route('seeker.assessments.index'),
                ] : null,
                'recentApplications' => [],
                'featuredJobs' => [],
            ]);
        }

        $recentApplications = $user->applications()
            ->recruitment()
            ->with(['job.company', 'job.location'])
            ->latest()
            ->take(5)
            ->get();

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
            'isInternalEmployee' => false,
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
            'internalSummary' => null,
            'internalSessions' => [],
            'blockedSession' => null,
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
