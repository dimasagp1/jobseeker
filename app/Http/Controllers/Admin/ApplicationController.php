<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationStatusUpdatedMail;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\ApplicationQuestionnaireFormatter;
use App\Services\PsychologicalReportFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    protected string $allowedStatuses = 'pending,reviewed,shortlisted,test_invited,test_in_progress,test_completed,interview,rejected,accepted';

    public function index(Request $request): Response
    {
        $jobs = Job::withTrashed()->latest()->get(['id', 'title']);

        $relations = [
            'job' => fn ($q) => $q->withTrashed(),
            'user',
        ];
        if (Schema::hasTable('kraepelin_tests')) {
            $relations[] = 'kraepelinTest';
        }
        if (Schema::hasTable('psychological_test_results')) {
            $relations[] = 'psychologicalResults';
        }

        $query = JobApplication::with($relations);
        if (Schema::hasTable('job_application_references')) {
            $query->withCount('references');
        }

        if ($request->filled('job_id')) {
            $query->where('job_id', $request->job_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('job', fn ($jq) => $jq->where('title', 'like', "%{$search}%"));
            });
        }

        $applications = $query->latest()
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
                    'job_title' => $app->job?->title ?? 'Lowongan Dihapus',
                    'status' => $app->status,
                    'status_label' => $app->status_label ?? ucfirst(str_replace('_', ' ', (string) $app->status)),
                    'has_cv' => (bool) $app->cv_path,
                    'questionnaire' => ApplicationQuestionnaireFormatter::summarize($app->answers),
                    'references_count' => (int) ($app->references_count ?? 0),
                    'tests' => [
                        'kra' => (bool) $hasKraepelin,
                        'disc' => (bool) $hasDisc,
                        'msdt' => (bool) $hasMsdt,
                        'papi' => (bool) $hasPapi,
                    ],
                    'created_formatted' => $app->created_at?->translatedFormat('d M Y'),
                ];
            });

        return Inertia::render('Admin/Applications/Index', [
            'applications' => $applications,
            'jobs' => $jobs,
            'filters' => $request->only(['job_id', 'status', 'search']),
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.applications.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'job_id' => 'required|exists:jobs,id',
            'user_id' => 'required|exists:users,id',
            'cv_path' => 'required|file|mimes:pdf,doc,docx|max:2048',
            'cover_letter' => 'nullable|string',
        ]);

        if (JobApplication::where('job_id', $request->job_id)->where('user_id', $request->user_id)->exists()) {
            return back()->withInput()->with('error', 'Kandidat ini sudah terdaftar melamar pada lowongan tersebut.');
        }

        $path = $request->file('cv_path')->store('resumes', 'public');

        JobApplication::create([
            'job_id' => $request->job_id,
            'user_id' => $request->user_id,
            'cv_path' => $path,
            'cover_letter' => $request->cover_letter,
            'status' => 'pending',
        ]);

        return redirect()->route('admin.applications.index')->with('success', 'Lamaran berhasil ditambahkan.');
    }

    public function show(JobApplication $application): Response
    {
        $relations = [
            'job' => fn ($q) => $q->withTrashed(),
            'job.location',
            'user.seekerProfile.experiences',
            'user.seekerProfile.educations',
            'user.seekerProfile.skills',
        ];
        if (Schema::hasTable('job_application_references')) {
            $relations[] = 'references.referenceType';
        }
        if (Schema::hasTable('kraepelin_tests')) {
            $relations[] = 'kraepelinTest';
        }
        if (Schema::hasTable('psychological_test_results')) {
            $relations[] = 'psychologicalResults';
        }

        $application->load($relations);

        $psy = $application->relationLoaded('psychologicalResults') ? $application->psychologicalResults : collect();
        $disc = $psy->first(fn ($r) => strtolower(trim($r->test_type)) === 'disc' && strtolower(trim($r->status)) === 'completed');
        $msdt = $psy->first(fn ($r) => strtolower(trim($r->test_type)) === 'msdt' && strtolower(trim($r->status)) === 'completed');
        $papi = $psy->first(fn ($r) => strtolower(trim($r->test_type)) === 'papi' && strtolower(trim($r->status)) === 'completed');
        $kraepelin = $application->relationLoaded('kraepelinTest') && $application->kraepelinTest?->completed_at
            ? $application->kraepelinTest
            : null;

        $profile = $application->user?->seekerProfile;
        $experiences = $profile?->experiences
            ? $profile->experiences->map(fn ($exp) => [
                'id' => $exp->id,
                'job_title' => $exp->job_title,
                'company_name' => $exp->company_name,
                'location' => $exp->location,
                'period' => trim(
                    ($exp->start_date?->translatedFormat('M Y') ?? '-')
                    . ' – '
                    . ($exp->end_date ? $exp->end_date->translatedFormat('M Y') : 'Sekarang')
                ),
                'description' => $exp->description,
            ])->values()->all()
            : [];

        $educations = $profile?->educations
            ? $profile->educations->map(fn ($edu) => [
                'id' => $edu->id,
                'institution' => $edu->institution,
                'degree' => $edu->degree,
                'field_of_study' => $edu->field_of_study,
                'period' => trim(
                    ($edu->start_date?->format('Y') ?? '-')
                    . ' – '
                    . ($edu->end_date ? $edu->end_date->format('Y') : 'Sekarang')
                ),
            ])->values()->all()
            : [];

        $skills = ($profile && $profile->relationLoaded('skills'))
            ? $profile->getRelation('skills')->map(fn ($skill) => [
                'id' => $skill->id,
                'skill_name' => $skill->skill_name,
                'proficiency_level' => $skill->proficiency_level,
            ])->values()->all()
            : [];

        return Inertia::render('Admin/Applications/Show', [
            'application' => [
                'id' => $application->id,
                'status' => $application->status,
                'status_label' => $application->status_label ?? ucfirst(str_replace('_', ' ', (string) $application->status)),
                'cover_letter' => $application->cover_letter,
                'has_cover_letter_file' => (bool) $application->cover_letter_path,
                'cover_letter_url' => $application->cover_letter_path ? asset('storage/' . $application->cover_letter_path) : null,
                'cover_letter_filename' => $application->cover_letter_path ? basename($application->cover_letter_path) : null,
                'cover_letter_is_pdf' => $application->cover_letter_path ? str_ends_with(strtolower($application->cover_letter_path), '.pdf') : false,
                'download_cover_letter_url' => $application->cover_letter_path ? route('admin.applications.download-cover-letter', $application->id) : null,
                'notes' => $application->notes,
                'has_cv' => (bool) $application->cv_path,
                'cv_url' => $application->cv_path ? asset('storage/' . $application->cv_path) : null,
                'cv_filename' => $application->cv_path ? basename($application->cv_path) : null,
                'cv_is_pdf' => $application->cv_path ? str_ends_with(strtolower($application->cv_path), '.pdf') : false,
                'created_formatted' => $application->created_at?->translatedFormat('d M Y, H:i'),
                'job' => [
                    'id' => $application->job?->id,
                    'title' => $application->job?->title ?? 'Lowongan Dihapus',
                    'location' => $application->job?->location?->name ?? '-',
                ],
                'candidate' => [
                    'name' => $application->user?->name ?? 'Kandidat',
                    'email' => $application->user?->email ?? '-',
                    'avatar_url' => $application->user?->avatar ? asset('storage/' . $application->user->avatar) : null,
                    'phone' => $profile?->phone ?? '-',
                    'city' => $profile?->home_location_details ?: ($profile?->city ?: '-'),
                    'address' => $profile?->address ?: null,
                    'education_level' => $profile?->education_level ?? '-',
                    'summary' => $profile?->summary ?: ($profile?->bio ?: null),
                    'experiences' => $experiences,
                    'educations' => $educations,
                    'skills' => $skills,
                ],
                'questionnaire' => ApplicationQuestionnaireFormatter::format($application->answers),
                'references' => $application->relationLoaded('references')
                    ? ApplicationQuestionnaireFormatter::formatReferences($application->references)
                    : [],
                'psychological' => [
                    'kraepelin' => PsychologicalReportFormatter::formatKraepelin($kraepelin, $application),
                    'disc' => PsychologicalReportFormatter::formatDisc($disc, $application),
                    'msdt' => PsychologicalReportFormatter::formatMsdt($msdt, $application),
                    'papi' => PsychologicalReportFormatter::formatPapi($papi, $application),
                    'all_pdf_url' => route('admin.applications.all-psychological-pdf', $application->id),
                    'all_preview_url' => route('admin.applications.all-psychological-pdf', ['application' => $application->id, 'preview' => 1]),
                ],
                'download_cv_url' => route('admin.applications.download-cv', $application->id),
            ],
        ]);
    }

    public function edit(JobApplication $application)
    {
        return redirect()->route('admin.applications.show', $application->id);
    }

    public function update(Request $request, JobApplication $application)
    {
        $request->validate([
            'status' => 'required|in:' . $this->allowedStatuses,
            'cover_letter' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $application->update([
            'status' => $request->status,
            'cover_letter' => $request->input('cover_letter', $application->cover_letter),
            'notes' => $request->notes,
        ]);

        try {
            $application->load(['user', 'job.company']);
            Mail::to($application->user->email)->send(new ApplicationStatusUpdatedMail($application, $request->notes));
        } catch (\Exception $e) {
            Log::warning('Gagal mengirim email status lamaran admin: ' . $e->getMessage());
        }

        return back()->with('success', 'Status dan catatan lamaran berhasil diperbarui.');
    }

    public function destroy(JobApplication $application)
    {
        if ($application->cv_path && Storage::disk('public')->exists($application->cv_path)) {
            Storage::disk('public')->delete($application->cv_path);
        }
        if ($application->cover_letter_path && Storage::disk('public')->exists($application->cover_letter_path)) {
            Storage::disk('public')->delete($application->cover_letter_path);
        }

        if (Schema::hasTable('kraepelin_tests') && $application->kraepelinTest) {
            $application->kraepelinTest->delete();
        }

        $application->delete();
        return redirect()->route('admin.applications.index')->with('success', 'Data lamaran berhasil dihapus.');
    }

    public function updateStatus(Request $request, JobApplication $application)
    {
        $request->validate([
            'status' => 'required|in:' . $this->allowedStatuses,
            'notes' => 'nullable|string',
        ]);

        $updateData = ['status' => $request->status];
        if ($request->has('notes')) {
            $updateData['notes'] = $request->notes;
        }
        $application->update($updateData);

        try {
            $application->load(['user', 'job.company']);
            Mail::to($application->user->email)->send(new ApplicationStatusUpdatedMail($application, $application->notes));
        } catch (\Exception $e) {
            Log::warning('Gagal mengirim email update status admin: ' . $e->getMessage());
        }

        return back()->with('success', 'Status lamaran berhasil diperbarui.');
    }

    public function downloadCv(JobApplication $application)
    {
        if (!$application->cv_path || !Storage::disk('public')->exists($application->cv_path)) {
            return back()->with('error', 'Maaf, file CV tidak ditemukan di server.');
        }

        return Storage::disk('public')->download($application->cv_path);
    }

    public function downloadCoverLetter(JobApplication $application)
    {
        if (!$application->cover_letter_path || !Storage::disk('public')->exists($application->cover_letter_path)) {
            return back()->with('error', 'Maaf, file surat lamaran tidak ditemukan di server.');
        }

        return Storage::disk('public')->download($application->cover_letter_path);
    }
}
