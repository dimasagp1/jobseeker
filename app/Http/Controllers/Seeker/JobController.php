<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\JobApplication;
use App\Models\JobApplicationReference;
use App\Models\ReferenceType;
use App\Mail\ApplicationStatusUpdatedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class JobController extends Controller
{
    /**
     * Menampilkan daftar lowongan kerja yang tersedia (Published).
     */
    public function index(Request $request)
    {
        Job::closeExpiredJobs();

        $query = Job::with('company')->withCount('applications')->active();

        // Filter berdasarkan keyword (Judul Pekerjaan atau Nama Perusahaan)
        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->keyword . '%')
                    ->orWhereHas('company', function ($c) use ($request) {
                        $c->where('company_name', 'like', '%' . $request->keyword . '%');
                    });
            });
        }

        // Filter Berdasarkan Lokasi
        if ($request->filled('location')) {
            $query->where('location_id', $request->location);
        }

        // Filter Berdasarkan Kategori
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        $jobs = $query->latest()->paginate(12);
        $locations = JobLocation::all();
        $categories = JobCategory::all();

        return view('seeker.jobs.index', compact('jobs', 'locations', 'categories'));
    }

    /**
     * Menampilkan detail lowongan kerja tertentu.
     */
    public function show(Job $job)
    {
        Job::closeExpiredJobs();

        if (!$job->isActive()) {
            abort(404);
        }

        $user = auth()->user();
        $profile = $user->seekerProfile;

        // Audit Kelengkapan Profil untuk Tombol Apply di View
        $profileStatus = [
            'foto'      => !empty($user->avatar),
            'deskripsi' => !empty($profile?->summary),
            'resume'    => !empty($profile?->resume_path),
            'riwayat'   => ($profile?->experiences->count() > 0 || $profile?->educations->count() > 0)
        ];

        // Syarat minimal: Foto, Deskripsi, dan Resume
        $isProfileComplete = $profileStatus['foto'] && $profileStatus['deskripsi'] && $profileStatus['resume'];

        // Cek status lamaran user saat ini
        $hasApplied = $user->applications()->where('job_id', $job->id)->exists();
        $isAcceptedSomewhere = $user->applications()->where('status', 'accepted')->exists();
        $hasActiveApplication = $user->applications()->whereNotIn('status', ['rejected', 'accepted'])->exists();
        $isSaved = $user->savedJobs()->where('jobs.id', $job->id)->exists();

        // Increment View Count
        $job->increment('views');

        return view('seeker.jobs.show', compact(
            'job',
            'isProfileComplete',
            'profileStatus',
            'hasApplied',
            'isAcceptedSomewhere',
            'hasActiveApplication',
            'isSaved'
        ));
    }

    /**
     * Menampilkan form pendaftaran lowongan (Multi-step).
     */
    public function showApplyForm(Job $job)
    {
        Job::closeExpiredJobs();

        if (!$job->isActive()) {
            abort(404);
        }

        $user = Auth::user();
        $profile = $user->seekerProfile;

        // Proteksi: Wajib Profil Lengkap
        $isProfileComplete = $profile && $profile->summary && $profile->resume_path && $user->avatar;
        if (!$isProfileComplete) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Lengkapi profil Anda terlebih dahulu.');
        }

        // Proteksi: Tidak boleh melamar jika ada lamaran yang sedang aktif
        $hasActiveApplication = $user->applications()->whereNotIn('status', ['rejected', 'accepted'])->exists();
        if ($hasActiveApplication) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Anda memiliki lamaran yang sedang diproses.');
        }

        // Proteksi: Tidak boleh melamar posisi yang sama dua kali
        if ($user->applications()->where('job_id', $job->id)->exists()) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Anda sudah melamar posisi ini.');
        }

        $referenceTypes = ReferenceType::active()->orderBy('name')->get();

        return view('seeker.jobs.apply', compact('job', 'user', 'profile', 'referenceTypes'));
    }

    /**
     * Memproses data lamaran kerja (Submit Form).
     */
    public function submitApplication(Request $request, Job $job)
    {
        Job::closeExpiredJobs();

        if (!$job->isActive()) {
            return redirect()->route('seeker.jobs.index')->with('error', 'Lowongan ini sudah tidak aktif.');
        }

        $user = Auth::user();
        $profile = $user->seekerProfile;

        // 1. Validasi Keamanan Akhir
        if ($user->applications()->whereNotIn('status', ['rejected', 'accepted'])->exists()) {
            return redirect()->route('seeker.jobs.show', $job)->with('error', 'Gagal: Anda memiliki lamaran aktif.');
        }

        // Normalisasi input referensi kerja sebelum validasi (termasuk membersihkan format No WhatsApp)
        if ($request->has('references') && is_array($request->input('references'))) {
            $normalizedReferences = collect($request->input('references'))
                ->map(function ($item) {
                    if (!is_array($item)) {
                        return $item;
                    }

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

        // 2. Validasi Input
        $validated = $request->validate([
            'resume'            => 'required_without:use_existing_resume|file|mimes:pdf,doc,docx|max:5120',
            'cover_letter_file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'q1' => 'required', 'q2' => 'required', 'q3' => 'required', 'q4' => 'required', 'q5' => 'required|numeric',
            'q6' => 'required', 'q7' => 'required', 'q8' => 'required', 'q9' => 'required', 'q10' => 'required',
            'q11' => 'required', 'q12' => 'required', 'q13' => 'required', 'q14' => 'required', 'q15' => 'required|date',
            'references'                     => ['required', 'array', 'min:1'],
            'references.*.reference_type_id' => ['required', 'integer', Rule::exists('reference_types', 'id')->where('is_active', true)],
            'references.*.full_name'         => ['required', 'string', 'max:255'],
            'references.*.relationship'      => ['required', 'string', 'max:255'],
            'references.*.whatsapp_number'   => ['required', 'string', 'max:30', 'regex:/^(\+[1-9][0-9]{7,14}|(0|62)[0-9]{8,14})$/'],
            'references.*.email'             => ['required', 'email', 'max:255'],
        ], [
            'references.required' => 'Minimal satu data referensi kerja wajib diisi.',
            'references.min' => 'Minimal satu data referensi kerja wajib diisi.',
            'references.*.reference_type_id.required' => 'Jenis referensi kerja wajib dipilih.',
            'references.*.reference_type_id.exists' => 'Jenis referensi kerja yang dipilih tidak valid atau sudah tidak aktif.',
            'references.*.full_name.required' => 'Nama lengkap referensi kerja wajib diisi.',
            'references.*.relationship.required' => 'Hubungan dengan referensi kerja wajib diisi.',
            'references.*.whatsapp_number.required' => 'Nomor WhatsApp referensi kerja wajib diisi.',
            'references.*.whatsapp_number.regex' => 'Format nomor WhatsApp tidak valid. Gunakan nomor aktif seperti 081234567890 atau +6281234567890.',
            'references.*.email.required' => 'Email aktif referensi kerja wajib diisi.',
            'references.*.email.email' => 'Format email aktif referensi kerja tidak valid.',
        ]);

        // 3. Handling Files (Resume & Cover Letter)
        if ($request->has('use_existing_resume') && $profile->resume_path) {
            $cvPath = $profile->resume_path;
        } else {
            $cvPath = $request->file('resume')->store('resumes', 'public');
        }

        $clPath = null;
        if ($request->hasFile('cover_letter_file')) {
            $clPath = $request->file('cover_letter_file')->store('cover_letters', 'public');
        }

        // 4. Mapping Jawaban Kuesioner (q1 - q15)
        $answers = $request->only([
            'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'q11', 'q12', 'q13', 'q14', 'q15'
        ]);

        $referenceTypeNames = ReferenceType::whereIn(
            'id',
            collect($validated['references'])->pluck('reference_type_id')->unique()
        )->pluck('name', 'id');

        // 5. Simpan Data Lamaran & Referensi Kerja ke Database
        $application = DB::transaction(function () use ($user, $job, $cvPath, $clPath, $answers, $validated, $referenceTypeNames) {
            $application = $user->applications()->create([
                'job_id'            => $job->id,
                'cv_path'           => $cvPath,
                'cover_letter_path' => $clPath,
                'answers'           => $answers,
                'status'            => 'pending',
            ]);

            $referencePayloads = collect($validated['references'])->map(function ($ref) use ($referenceTypeNames) {
                $typeId = (int) $ref['reference_type_id'];

                return [
                    'reference_type_id'   => $typeId,
                    'reference_type_name' => $referenceTypeNames[$typeId] ?? '',
                    'full_name'           => $ref['full_name'],
                    'relationship'        => $ref['relationship'],
                    'whatsapp_number'     => $ref['whatsapp_number'],
                    'email'               => $ref['email'],
                ];
            })->all();

            $application->references()->createMany($referencePayloads);

            return $application;
        });

        // 6. Kirim email pemberitahuan ke kandidat
        try {
            $application->load(['user', 'job.company']);
            Mail::to($user->email)->send(new ApplicationStatusUpdatedMail($application));
        } catch (\Exception $e) {
            Log::warning('Gagal mengirim email konfirmasi lamaran: ' . $e->getMessage());
        }

        return redirect()->route('seeker.applications.index')->with('success', 'Lamaran Anda berhasil dikirim ke perusahaan.');
    }

    /**
     * Fitur Simpan Lowongan (Bookmark).
     */
    public function save(Job $job)
    {
        Auth::user()->savedJobs()->syncWithoutDetaching([$job->id]);
        return back()->with('success', 'Lowongan berhasil disimpan.');
    }

    /**
     * Fitur Hapus Simpanan Lowongan.
     */
    public function unsave(Job $job)
    {
        Auth::user()->savedJobs()->detach($job->id);
        return back()->with('success', 'Lowongan dihapus dari daftar simpan.');
    }
}