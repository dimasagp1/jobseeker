<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationStatusUpdatedMail;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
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

        return Inertia::render('Admin/Applications/Show', [
            'application' => [
                'id' => $application->id,
                'status' => $application->status,
                'status_label' => $application->status_label ?? ucfirst(str_replace('_', ' ', (string) $application->status)),
                'cover_letter' => $application->cover_letter,
                'notes' => $application->notes,
                'has_cv' => (bool) $application->cv_path,
                'cv_url' => $application->cv_path ? asset('storage/' . $application->cv_path) : null,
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
                    'phone' => $application->user?->seekerProfile?->phone ?? '-',
                    'city' => $application->user?->seekerProfile?->city ?? '-',
                    'education_level' => $application->user?->seekerProfile?->education_level ?? '-',
                    'experiences' => $application->user?->seekerProfile?->experiences ?? [],
                    'educations' => $application->user?->seekerProfile?->educations ?? [],
                    'skills' => $application->user?->seekerProfile?->relationLoaded('skills')
                        ? $application->user->seekerProfile->getRelation('skills')
                        : [],
                ],
                'references' => $application->relationLoaded('references') ? $application->references->map(fn ($r) => [
                    'id' => $r->id,
                    'type' => $r->referenceType?->name ?? 'Referensi',
                    'name' => $r->name,
                    'company' => $r->company,
                    'position' => $r->position,
                    'phone' => $r->phone,
                    'email' => $r->email,
                ]) : [],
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
}
