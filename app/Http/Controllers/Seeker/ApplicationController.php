<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Services\ApplicationQuestionnaireFormatter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function index(): Response
    {
        $applications = Auth::user()
            ->applications()
            ->recruitment()
            ->with(['job.company', 'job.location'])
            ->latest()
            ->paginate(10)
            ->through(fn (JobApplication $app) => [
                'id' => $app->id,
                'job_title' => $app->job?->title ?? 'Lowongan Dihapus',
                'company_name' => $app->job?->company?->company_name ?? config('app.name', 'HerbaTech'),
                'location_name' => $app->job?->location?->name ?? '-',
                'status' => $app->status,
                'status_label' => $app->status_label ?? ucfirst(str_replace('_', ' ', (string) $app->status)),
                'questionnaire' => ApplicationQuestionnaireFormatter::summarize($app->answers),
                'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                'created_human' => $app->created_at?->diffForHumans(),
            ]);

        return Inertia::render('Seeker/Applications/Index', [
            'applications' => $applications,
        ]);
    }

    public function show(JobApplication $application)
    {
        if ($application->user_id !== Auth::id()) {
            abort(403);
        }

        if ($application->isInternalAssessment()) {
            return redirect()->route('seeker.assessments.index');
        }

        $relations = ['job.company', 'job.location'];
        if (Schema::hasTable('kraepelin_tests')) {
            $relations[] = 'kraepelinTest';
        }
        if (Schema::hasTable('psychological_test_results')) {
            $relations[] = 'psychologicalResults';
        }
        if (Schema::hasTable('job_application_references')) {
            $relations[] = 'references.referenceType';
        }

        $application->load($relations);

        $assessments = collect($application->buildAssessmentModules())->values();

        return Inertia::render('Seeker/Applications/Show', [
            'application' => [
                'id' => $application->id,
                'is_internal_assessment' => $application->isInternalAssessment(),
                'code' => ($application->isInternalAssessment() ? 'PSY-' : 'APP-') . str_pad((string) $application->id, 5, '0', STR_PAD_LEFT),
                'status' => $application->status,
                'status_label' => $application->status_label ?? ucfirst(str_replace('_', ' ', (string) $application->status)),
                'notes' => $application->notes,
                'created_formatted' => $application->created_at?->translatedFormat('d M Y, H:i'),
                'job_title' => $application->display_title,
                'company_name' => $application->isInternalAssessment()
                    ? config('app.name', 'HerbaTech')
                    : ($application->job?->company?->company_name ?? config('app.name', 'HerbaTech')),
                'location_name' => $application->isInternalAssessment()
                    ? 'Asesmen Karyawan Internal'
                    : ($application->job?->location?->name ?? '-'),
                'show_assessments' => in_array($application->status, ['test_invited', 'test_in_progress', 'test_completed'], true),
                'test_access_enabled' => (bool) $application->test_access_enabled,
                'is_access_open' => $application->isTestAccessOpen(),
                'test_expires_formatted' => $application->test_expires_at?->translatedFormat('d M Y, H:i'),
                'blocked_reason' => $application->getTestAccessBlockedReason(),
                'assessments' => $assessments,
                'cv_url' => $application->cv_path ? asset('storage/' . $application->cv_path) : null,
                'cv_filename' => $application->cv_path ? basename($application->cv_path) : null,
                'cover_letter_url' => $application->cover_letter_path ? asset('storage/' . $application->cover_letter_path) : null,
                'cover_letter_filename' => $application->cover_letter_path ? basename($application->cover_letter_path) : null,
                'questionnaire' => ApplicationQuestionnaireFormatter::format($application->answers),
                'references' => $application->relationLoaded('references')
                    ? ApplicationQuestionnaireFormatter::formatReferences($application->references)
                    : [],
            ],
        ]);
    }

    public function destroy(JobApplication $application)
    {
        if ($application->user_id !== Auth::id()) {
            abort(403);
        }

        if ($application->status !== 'pending') {
            return back()->with('error', 'Lamaran yang sedang diproses tidak dapat dibatalkan.');
        }

        $application->delete();
        return back()->with('success', 'Lamaran berhasil dibatalkan.');
    }
}
