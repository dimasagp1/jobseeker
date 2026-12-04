<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationStatusUpdatedMail;
use App\Models\Job;
use App\Models\JobApplicationReference;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\ReferenceType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobController extends Controller
{
    public function index(Request $request): Response
    {
        Job::closeExpiredJobs();

        $user = Auth::user();
        $savedIds = $user->savedJobs()->pluck('jobs.id')->all();

        $query = Job::with(['company', 'location', 'category'])->withCount('applications')->active();

        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('title', 'like', "%{$kw}%")
                    ->orWhere('description', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('location')) {
            $query->where('location_id', $request->location);
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('work_setting')) {
            $query->where('work_setting', $request->work_setting);
        }

        $jobs = $query->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Job $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'company_name' => $job->company?->company_name ?? config('app.name', 'HerbaTech'),
                'location_name' => $job->location?->name ?? ($job->is_remote ? 'Remote' : '-'),
                'category_name' => $job->category?->name ?? 'Umum',
                'work_setting' => $job->work_setting ?? 'on_site',
                'job_type' => $job->job_type,
                'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
                'is_featured' => (bool) $job->is_featured,
                'is_saved' => in_array($job->id, $savedIds, true),
                'applications_count' => $job->applications_count ?? 0,
                'deadline_formatted' => $job->deadline ? $job->deadline->translatedFormat('d M Y') : null,
                'created_human' => $job->created_at?->diffForHumans(),
            ]);

        return Inertia::render('Seeker/Jobs/Index', [
            'jobs' => $jobs,
            'locations' => JobLocation::orderBy('name')->get(['id', 'name']),
            'categories' => JobCategory::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['keyword', 'location', 'category', 'work_setting']),
        ]);
    }

    public function show(Job $job): Response
    {
        Job::closeExpiredJobs();

        if (!$job->isActive()) {
            abort(404);
        }

        $job->load(['company', 'location', 'category'])->loadCount('applications');

        $user = Auth::user();
        $profile = $user->seekerProfile;
        if ($profile) {
            $profile->loadMissing(['experiences', 'educations']);
        }

        $profileStatus = [
            'foto' => !empty($user->avatar),
            'deskripsi' => !empty($profile?->summary),
            'resume' => !empty($profile?->resume_path),
            'riwayat' => ($profile && ($profile->experiences->count() > 0 || $profile->educations->count() > 0)),
        ];

        $isProfileComplete = $profileStatus['foto'] && $profileStatus['deskripsi'] && $profileStatus['resume'];

        $hasApplied = $user->applications()->recruitment()->where('job_id', $job->id)->exists();
        $isAcceptedSomewhere = $user->applications()->recruitment()->where('status', 'accepted')->exists();
        $hasActiveApplication = $user->applications()->recruitment()->whereNotIn('status', ['rejected', 'accepted'])->exists();
        $isSaved = $user->savedJobs()->where('jobs.id', $job->id)->exists();

        $job->increment('views');

        return Inertia::render('Seeker/Jobs/Show', [
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
                'company_name' => $job->company?->company_name ?? config('app.name', 'HerbaTech'),
                'location_name' => $job->location?->name ?? '-',
                'category_name' => $job->category?->name ?? 'Umum',
                'work_setting' => $job->work_setting ?? 'on_site',
                'job_type' => $job->job_type,
                'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
                'education_level' => $job->education_level,
                'experience_level' => $job->experience_level,
                'vacancy' => $job->vacancy ?? 1,
                'deadline_formatted' => $job->deadline ? $job->deadline->translatedFormat('d M Y') : '-',
                'description' => $job->description,
                'requirements' => $job->requirements,
                'responsibilities' => $job->responsibilities,
                'applications_count' => $job->applications_count ?? 0,
                'share_url' => route('public.jobs.show', $job->slug ?? $job->id),
            ],
            'isProfileComplete' => $isProfileComplete,
            'profileStatus' => $profileStatus,
            'hasApplied' => $hasApplied,
            'isAcceptedSomewhere' => $isAcceptedSomewhere,
            'hasActiveApplication' => $hasActiveApplication,
            'isSaved' => $isSaved,
        ]);
    }

    public function showApplyForm(Job $job)
    {
        Job::closeExpiredJobs();

        if (!$job->isActive()) {
            abort(404);
        }

        $user = Auth::user();
        $profile = $user->seekerProfile;

        $isProfileComplete = $profile && $profile->summary && $profile->resume_path && $user->avatar;
        if (!$isProfileComplete) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Lengkapi foto profil, ringkasan, dan CV Anda terlebih dahulu.');
        }

        $hasActiveApplication = $user->applications()->recruitment()->whereNotIn('status', ['rejected', 'accepted'])->exists();
        if ($hasActiveApplication) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Anda masih memiliki lamaran yang sedang diproses.');
        }

        if ($user->applications()->recruitment()->where('job_id', $job->id)->exists()) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Anda sudah melamar posisi ini.');
        }

        $referenceTypes = Schema::hasTable('reference_types')
            ? ReferenceType::active()->orderBy('name')->get(['id', 'name', 'description'])
            : collect();

        return Inertia::render('Seeker/Jobs/Apply', [
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
                'location_name' => $job->location?->name ?? '-',
            ],
            'applicant' => [
                'name' => $user->name,
                'email' => $user->email,
                'address' => $profile?->address ?: ($profile?->home_location_details ?? ''),
                'has_resume' => (bool) $profile?->resume_path,
                'resume_filename' => $profile?->resume_filename ?? 'CV_Profil.pdf',
            ],
            'referenceTypes' => $referenceTypes,
        ]);
    }

    public function submitApplication(Request $request, Job $job)
    {
        Job::closeExpiredJobs();

        if (!$job->isActive()) {
            return redirect()->route('seeker.jobs.index')->with('error', 'Lowongan ini sudah tidak aktif.');
        }

        $user = Auth::user();
        $profile = $user->seekerProfile;

        if ($user->applications()->recruitment()->whereNotIn('status', ['rejected', 'accepted'])->exists()) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Gagal: Anda memiliki lamaran aktif.');
        }

        if ($request->has('references') && is_array($request->input('references'))) {
            $normalizedReferences = collect($request->input('references'))
                ->map(function ($item) {
                    if (!is_array($item)) return $item;
                    return [
                        'reference_type_id' => $item['reference_type_id'] ?? null,
                        'full_name' => isset($item['full_name']) ? trim((string) $item['full_name']) : null,
                        'relationship' => isset($item['relationship']) ? trim((string) $item['relationship']) : null,
                        'whatsapp_number' => JobApplicationReference::normalizeWhatsappInput($item['whatsapp_number'] ?? ''),
                        'email' => isset($item['email']) ? trim((string) $item['email']) : null,
                    ];
                })
                ->values()
                ->all();

            $request->merge(['references' => $normalizedReferences]);
        }

        $rules = [
            'resume' => [
                Rule::requiredIf(fn () => !$request->boolean('use_existing_resume') || !$profile?->resume_path),
                'nullable',
                'file',
                'mimes:pdf,doc,docx',
                'max:5120',
            ],
            'cover_letter_file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'q1' => 'required', 'q2' => 'required', 'q3' => 'required', 'q4' => 'required', 'q5' => 'required|numeric',
            'q6' => 'required', 'q7' => 'required', 'q8' => 'required', 'q9' => 'required', 'q10' => 'required',
            'q11' => 'required', 'q12' => 'required', 'q13' => 'required', 'q14' => 'required', 'q15' => 'required|date',
            'q16' => 'required|string|max:1000',
        ];

        $hasRefTable = Schema::hasTable('reference_types')
            && Schema::hasTable('job_application_references')
            && ReferenceType::active()->exists();
        if ($hasRefTable) {
            $rules['references'] = ['required', 'array', 'min:1'];
            $rules['references.*.reference_type_id'] = ['required', 'integer', Rule::exists('reference_types', 'id')->where('is_active', true)];
            $rules['references.*.full_name'] = ['required', 'string', 'max:255'];
            $rules['references.*.relationship'] = ['required', 'string', 'max:255'];
            $rules['references.*.whatsapp_number'] = ['required', 'string', 'max:30', 'regex:/^(\+[1-9][0-9]{7,14}|(0|62)[0-9]{8,14})$/'];
            $rules['references.*.email'] = ['required', 'email', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'resume.required' => 'Silakan unggah dokumen CV Anda.',
            'q5.required' => 'Ekspektasi gaji bulanan wajib diisi.',
            'q5.numeric' => 'Ekspektasi gaji bulanan harus berupa angka.',
            'q7.required' => 'Jawaban pencapaian terbesar wajib diisi.',
            'q8.required' => 'Jawaban keahlian spesifik wajib diisi.',
            'q10.required' => 'Jawaban budaya kerja wajib diisi.',
            'q11.required' => 'Jawaban menyikapi kritik wajib diisi.',
            'q12.required' => 'Jawaban menghadapi perbedaan pendapat wajib diisi.',
            'q13.required' => 'Jawaban motivasi melamar wajib diisi.',
            'q14.required' => 'Jawaban target karier wajib diisi.',
            'q15.required' => 'Tanggal tercepat mulai bekerja wajib diisi.',
            'q16.required' => 'Alamat domisili saat ini wajib diisi.',
            'references.required' => 'Minimal satu data referensi kerja wajib diisi.',
            'references.*.full_name.required' => 'Nama lengkap referensi wajib diisi.',
            'references.*.relationship.required' => 'Hubungan dengan referensi wajib diisi.',
            'references.*.whatsapp_number.required' => 'Nomor WhatsApp referensi wajib diisi.',
            'references.*.whatsapp_number.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'references.*.email.required' => 'Email referensi wajib diisi.',
            'references.*.email.email' => 'Format email referensi tidak valid.',
        ]);

        if ($request->boolean('use_existing_resume') && $profile?->resume_path) {
            $cvPath = $profile->resume_path;
        } else {
            $cvPath = $request->file('resume')->store('resumes', 'public');
        }

        $clPath = $request->hasFile('cover_letter_file')
            ? $request->file('cover_letter_file')->store('cover_letters', 'public')
            : null;

        $answers = $request->only(['q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12', 'q13', 'q14', 'q15', 'q16']);
        $answers['q16'] = trim((string) ($answers['q16'] ?? ''));

        $application = DB::transaction(function () use ($user, $profile, $job, $cvPath, $clPath, $answers, $validated, $hasRefTable) {
            if ($profile && blank($profile->address) && $answers['q16'] !== '') {
                $profile->update(['address' => $answers['q16']]);
            }

            $application = $user->applications()->create([
                'job_id' => $job->id,
                'cv_path' => $cvPath,
                'cover_letter_path' => $clPath,
                'answers' => $answers,
                'status' => 'pending',
            ]);

            if ($hasRefTable && !empty($validated['references'])) {
                $referenceTypeNames = ReferenceType::whereIn(
                    'id',
                    collect($validated['references'])->pluck('reference_type_id')->unique()
                )->pluck('name', 'id');

                $payloads = collect($validated['references'])->map(fn ($ref) => [
                    'reference_type_id' => (int) $ref['reference_type_id'],
                    'reference_type_name' => $referenceTypeNames[(int) $ref['reference_type_id']] ?? '',
                    'full_name' => $ref['full_name'],
                    'relationship' => $ref['relationship'],
                    'whatsapp_number' => $ref['whatsapp_number'],
                    'email' => $ref['email'],
                ])->all();

                $application->references()->createMany($payloads);
            }

            return $application;
        });

        try {
            $application->load(['user', 'job.company']);
            Mail::to($user->email)->send(new ApplicationStatusUpdatedMail($application));
        } catch (\Exception $e) {
            Log::warning('Gagal mengirim email konfirmasi lamaran: ' . $e->getMessage());
        }

        return redirect()->route('seeker.applications.index')->with('success', 'Lamaran Anda berhasil dikirim.');
    }

    public function save(Job $job)
    {
        Auth::user()->savedJobs()->syncWithoutDetaching([$job->id]);
        return back()->with('success', 'Lowongan disimpan.');
    }

    public function unsave(Job $job)
    {
        Auth::user()->savedJobs()->detach($job->id);
        return back()->with('success', 'Lowongan dihapus dari simpanan.');
    }
}
