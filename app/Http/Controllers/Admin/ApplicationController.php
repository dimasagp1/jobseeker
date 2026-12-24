<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationStatusUpdatedMail;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\ApplicationQuestionnaireFormatter;
use App\Services\CandidateProfileFormatter;
use App\Services\PsychologicalReportFormatter;
use App\Support\ListReturnRedirect;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        $query = JobApplication::recruitment()->with($relations);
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
            'filters' => $request->only(['job_id', 'status', 'search', 'view']),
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

        return Inertia::render('Admin/Applications/Show', [
            'application' => [
                'id' => $application->id,
                'is_internal_assessment' => $application->isInternalAssessment(),
                'back_url' => $application->isInternalAssessment()
                    ? route('admin.assessments.index')
                    : route('admin.applications.index'),
                'status' => $application->status,
                'status_label' => $application->status_label ?? ucfirst(str_replace('_', ' ', (string) $application->status)),
                'required_tests' => $application->getEffectiveRequiredTests(),
                'test_access_enabled' => (bool) $application->test_access_enabled,
                'is_access_open' => $application->isTestAccessOpen(),
                'is_test_expired' => $application->isTestExpired(),
                'test_expires_at' => $application->test_expires_at?->format('Y-m-d\TH:i'),
                'test_expires_formatted' => $application->test_expires_at
                    ? $application->test_expires_at->translatedFormat('d M Y, H:i') . ' WIB'
                    : null,
                'test_progress' => $application->getTestProgress(),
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
                    'title' => $application->display_title,
                    'location' => $application->isInternalAssessment()
                        ? 'Asesmen Karyawan Internal'
                        : ($application->job?->location?->name ?? '-'),
                ],
                'candidate' => CandidateProfileFormatter::format($application->user),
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
        [$validated, $shouldUpdateDeadline, $parsedDeadline] = $this->validateStatusRequest($request, $application, [
            'cover_letter' => 'nullable|string',
        ]);

        $updateData = [
            'status' => $validated['status'],
            'cover_letter' => $request->input('cover_letter', $application->cover_letter),
            'notes' => $request->notes,
        ];

        if ($shouldUpdateDeadline) {
            $updateData['test_expires_at'] = $parsedDeadline;
        }

        $application->update($updateData);

        if (!$application->isInternalAssessment()) {
            try {
                $application->load(['user', 'job.company']);
                Mail::to($application->user->email)->send(new ApplicationStatusUpdatedMail($application, $request->notes));
            } catch (\Exception $e) {
                Log::warning('Gagal mengirim email status lamaran admin: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Status dan catatan lamaran berhasil diperbarui.');
    }

    public function destroy(Request $request, JobApplication $application)
    {
        $isInternal = $application->isInternalAssessment();

        if ($application->cv_path && Storage::disk('public')->exists($application->cv_path)) {
            Storage::disk('public')->delete($application->cv_path);
        }
        if ($application->cover_letter_path && Storage::disk('public')->exists($application->cover_letter_path)) {
            Storage::disk('public')->delete($application->cover_letter_path);
        }

        if (Schema::hasTable('kraepelin_tests') && $application->kraepelinTest) {
            $application->kraepelinTest->delete();
        }
        if (Schema::hasTable('psychological_test_results')) {
            $application->psychologicalResults()->delete();
        }

        $application->delete();

        if ($isInternal) {
            return ListReturnRedirect::to($request, 'admin.assessments.index', '/admin/assessments')
                ->with('success', 'Sesi psikotes karyawan berhasil dihapus.');
        }

        return ListReturnRedirect::to($request, 'admin.applications.index', '/admin/applications')
            ->with('success', 'Data lamaran berhasil dihapus.');
    }

    public function updateStatus(Request $request, JobApplication $application)
    {
        [$validated, $shouldUpdateDeadline, $parsedDeadline] = $this->validateStatusRequest($request, $application);

        $updateData = ['status' => $validated['status']];
        if ($request->has('notes')) {
            $updateData['notes'] = $request->notes;
        }
        if ($shouldUpdateDeadline) {
            $updateData['test_expires_at'] = $parsedDeadline;
        }
        $application->update($updateData);

        if (!$application->isInternalAssessment()) {
            try {
                $application->load(['user', 'job.company']);
                Mail::to($application->user->email)->send(new ApplicationStatusUpdatedMail($application, $application->notes));
            } catch (\Exception $e) {
                Log::warning('Gagal mengirim email update status admin: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Status lamaran berhasil diperbarui.');
    }

    /**
     * Validasi perubahan status seleksi beserta tenggat waktu pengerjaan psikotes.
     *
     * @return array{0: array<string, mixed>, 1: bool, 2: ?Carbon}
     */
    private function validateStatusRequest(Request $request, JobApplication $application, array $extraRules = []): array
    {
        $testStatuses = [JobApplication::STATUS_TEST_INVITED, JobApplication::STATUS_TEST_IN_PROGRESS];
        $incomingStatus = (string) $request->input('status');
        $requiresDeadline = !$application->isInternalAssessment() && in_array($incomingStatus, $testStatuses, true);

        $rules = array_merge([
            'status' => 'required|in:' . $this->allowedStatuses,
            'notes' => 'nullable|string',
            'test_expires_at' => [
                Rule::requiredIf($requiresDeadline),
                'nullable',
                'date',
            ],
        ], $extraRules);

        $validated = $request->validate($rules, [
            'test_expires_at.required' => 'Tenggat waktu pengerjaan psikotes wajib diisi saat memilih status Undangan Tes atau Sedang Tes.',
            'test_expires_at.date' => 'Format tenggat waktu pengerjaan psikotes tidak valid.',
        ]);

        $shouldUpdateDeadline = in_array($validated['status'], $testStatuses, true);
        $parsedDeadline = !empty($validated['test_expires_at'])
            ? Carbon::parse($validated['test_expires_at'], config('app.timezone', 'Asia/Jakarta'))
            : null;

        if ($shouldUpdateDeadline && $parsedDeadline !== null) {
            $existingFormatted = $application->test_expires_at?->format('Y-m-d\TH:i');
            $incomingFormatted = $parsedDeadline->format('Y-m-d\TH:i');
            if ($incomingFormatted !== $existingFormatted && $parsedDeadline->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'test_expires_at' => 'Tenggat waktu pengerjaan psikotes harus lebih dari waktu saat ini (WIB).',
                ]);
            }
        }

        return [$validated, $shouldUpdateDeadline, $parsedDeadline];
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
