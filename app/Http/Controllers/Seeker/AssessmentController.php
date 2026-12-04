<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $relations = ['job.company', 'job.location'];
        if (Schema::hasTable('kraepelin_tests')) {
            $relations[] = 'kraepelinTest';
        }
        if (Schema::hasTable('psychological_test_results')) {
            $relations[] = 'psychologicalResults';
        }

        $sessions = $user->applications()
            ->with($relations)
            ->where(function ($q) {
                $q->where('application_type', JobApplication::TYPE_INTERNAL_ASSESSMENT)
                    ->orWhereIn('status', [
                        JobApplication::STATUS_TEST_INVITED,
                        JobApplication::STATUS_TEST_IN_PROGRESS,
                        JobApplication::STATUS_TEST_COMPLETED,
                    ]);
            })
            ->latest()
            ->get()
            ->map(function (JobApplication $app) {
                $modules = $app->buildAssessmentModules();
                $completedCount = collect($modules)->where('completed', true)->count();

                return [
                    'id' => $app->id,
                    'code' => 'PSY-' . str_pad((string) $app->id, 5, '0', STR_PAD_LEFT),
                    'is_internal_assessment' => $app->isInternalAssessment(),
                    'title' => $app->display_title,
                    'subtitle' => $app->isInternalAssessment()
                        ? 'Asesmen Karyawan Internal'
                        : (($app->job?->company?->company_name ?? config('app.name', 'HerbaTech')) . ' · ' . ($app->job?->location?->name ?? '-')),
                    'status' => $app->status,
                    'status_label' => $app->status_label,
                    'notes' => $app->notes,
                    'test_access_enabled' => (bool) $app->test_access_enabled,
                    'is_access_open' => $app->isTestAccessOpen(),
                    'is_expired' => $app->isTestExpired(),
                    'blocked_reason' => $app->getTestAccessBlockedReason(),
                    'test_expires_formatted' => $app->test_expires_at?->translatedFormat('d M Y, H:i'),
                    'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                    'completed_count' => $completedCount,
                    'total_modules' => count($modules),
                    'modules' => $modules,
                ];
            })
            ->values();

        return Inertia::render('Seeker/Assessments/Index', [
            'sessions' => $sessions,
        ]);
    }
}
