<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\SeekerProfile;
use App\Models\Experience;
use App\Models\Education;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    private const SKILL_LEVEL_LABELS = [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Mahir',
        'expert' => 'Ahli',
    ];

    public function edit(): Response
    {
        $user = Auth::user();

        $profile = $this->resolveProfile($user);

        $profile->load(['experiences', 'educations', 'skills']);

        $isInternalEmployee = $user->isInternalEmployee();
        $isLocked = $user->applications()->recruitment()->where('status', 'pending')->exists();

        $points = 0;
        if ($isInternalEmployee) {
            $totalPoints = 4;
            if ($user->avatar) $points++;
            if ($profile->summary) $points++;
            if ($profile->phone && ($profile->address || $profile->home_location_details)) $points++;
            if ($profile->current_job || $profile->experiences->count() > 0 || $profile->educations->count() > 0) $points++;
        } else {
            $totalPoints = 5;
            if ($user->avatar) $points++;
            if ($profile->summary) $points++;
            if ($profile->phone && ($profile->address || $profile->home_location_details)) $points++;
            if ($profile->experiences->count() > 0 || $profile->educations->count() > 0) $points++;
            if ($profile->resume_path) $points++;
        }

        $completeness = (int) round(($points / $totalPoints) * 100);

        $genderLabel = match ($profile->gender) {
            'male' => 'Laki-laki',
            'female' => 'Perempuan',
            default => '',
        };

        return Inertia::render('Seeker/Profile/Edit', [
            'isInternalEmployee' => $isInternalEmployee,
            'profileData' => [
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatar ? asset('storage/' . $user->avatar) : null,
                'phone' => $profile->phone ?? '',
                'current_job' => $profile->current_job ?? '',
                'home_location_details' => $profile->home_location_details ?? '',
                'address' => $profile->address ?? '',
                'date_of_birth' => $profile->birth_date ? \Carbon\Carbon::parse($profile->birth_date)->format('Y-m-d') : '',
                'gender' => $genderLabel,
                'linkedin_url' => $profile->linkedin_url ?? '',
                'expected_salary' => $profile->expected_salary ?? '',
                'about' => $profile->summary ?? '',
                'resume_filename' => $profile->resume_filename ?? ($profile->resume_path ? basename($profile->resume_path) : null),
                'resume_url' => $profile->resume_path ? asset('storage/' . $profile->resume_path) : null,
                'experiences' => $profile->experiences->map(fn ($e) => [
                    'id' => $e->id,
                    'job_title' => $e->job_title,
                    'company_name' => $e->company_name,
                    'start_date' => $e->start_date,
                    'end_date' => $e->end_date,
                    'description' => $e->description,
                ]),
                'educations' => $profile->educations->map(fn ($ed) => [
                    'id' => $ed->id,
                    'institution' => $ed->institution,
                    'degree' => $ed->degree,
                    'field_of_study' => $ed->field_of_study,
                    'start_date' => $ed->start_date,
                    'end_date' => $ed->end_date,
                ]),
                'skills' => ($profile->relationLoaded('skills') ? $profile->getRelation('skills') : $profile->skills()->get())->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->skill_name ?? $s->name,
                    'level' => self::SKILL_LEVEL_LABELS[$s->proficiency_level] ?? ($s->proficiency_level ?? $s->level),
                ])->values(),
            ],
            'isLocked' => $isLocked,
            'completeness' => $completeness,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $profile = $this->resolveProfile($user);

        if ($user->applications()->recruitment()->where('status', 'pending')->exists()) {
            return redirect()->back()->with('error', 'Profil dikunci karena Anda memiliki lamaran aktif.');
        }

        $request->validate([
            'name'                  => 'nullable|string|max:255',
            'avatar'                => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'phone'                 => 'nullable|string|max:20',
            'current_job'           => 'nullable|string|max:255',
            'home_location_details' => 'nullable|string|max:255',
            'address'               => 'nullable|string|max:1000',
            'date_of_birth'         => 'nullable|date',
            'gender'                => 'nullable|string|in:Laki-laki,Perempuan',
            'linkedin_url'          => 'nullable|url|max:255',
            'expected_salary'       => 'nullable|numeric',
            'about'                 => 'nullable|string', 
            'languages'             => 'nullable|array',
            'resume'                => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ]);

        // --- UPDATE TABEL USERS ---
        if ($request->has('name')) {
            $user->name = $request->name;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }
        
        if ($user->isDirty()) {
            $user->save();
        }

        // --- UPDATE FILE RESUME ---
        if ($request->hasFile('resume')) {
            if ($profile->resume_path) {
                Storage::disk('public')->delete($profile->resume_path);
            }
            $file = $request->file('resume');
            $profile->resume_path = $file->store('resumes', 'public');
            $profile->resume_filename = $file->getClientOriginalName();
        }

        // --- UPDATE TABEL SEEKER PROFILES ---
        // Identitas Dasar
        if ($request->has('phone')) $profile->phone = $request->phone;
        if ($request->has('current_job')) $profile->current_job = $request->current_job;
        if ($request->has('home_location_details')) $profile->home_location_details = $request->home_location_details;
        if ($request->has('address')) $profile->address = $request->address;
        if ($request->has('date_of_birth')) $profile->birth_date = $request->date_of_birth;
        if ($request->has('linkedin_url')) $profile->linkedin_url = $request->linkedin_url;
        if ($request->has('expected_salary')) $profile->expected_salary = $request->expected_salary;
        
        // Mapping Gender ke Database Enum
        if ($request->has('gender')) {
            $genderMap = ['Laki-laki' => 'male', 'Perempuan' => 'female'];
            $profile->gender = $genderMap[$request->gender] ?? null;
        }

        // Bio & Skill
        if ($request->has('about')) {
            $profile->summary = $request->about;
        }
        
        // Penting: Kosongkan array jika tidak ada bahasa yang dicentang
        if ($request->has('about') || $request->has('languages')) {
            $profile->languages = $request->languages ?? [];
        }

        if ($profile->isDirty()) {
            $profile->save();
        }

        return back()->with('success', 'Perubahan profil berhasil disimpan!');
    }

    public function storeSkill(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'level' => 'required|string|max:100',
        ]);

        $proficiencyLevel = $this->normalizeSkillLevel($validated['level']);
        if ($proficiencyLevel === null) {
            throw ValidationException::withMessages([
                'level' => 'Tingkat keahlian harus Pemula, Menengah, Mahir, atau Ahli.',
            ]);
        }

        $profile = $this->resolveProfile(Auth::user());
        $profile->skills()->create([
            'skill_name' => $validated['name'],
            'proficiency_level' => $proficiencyLevel,
        ]);

        return back()->with('success', 'Keahlian berhasil ditambahkan!');
    }

    public function destroySkill(Skill $skill)
    {
        $this->authorizeOwner($skill->seeker_profile_id);
        $skill->delete();
        return back()->with('success', 'Keahlian berhasil dihapus.');
    }

    public function storeExperience(Request $request)
    {
        $validated = $request->validate([
            'job_title' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'description' => 'nullable|string',
        ]);

        $this->resolveProfile(Auth::user())->experiences()->create($validated);
        return back()->with('success', 'Riwayat karier berhasil ditambahkan!');
    }

    public function storeEducation(Request $request)
    {
        $validated = $request->validate([
            'institution' => 'required|string|max:255',
            'degree' => 'required|string|max:255',
            'field_of_study' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $this->resolveProfile(Auth::user())->educations()->create($validated);
        return back()->with('success', 'Riwayat pendidikan berhasil ditambahkan!');
    }

    public function destroyExperience(Experience $experience)
    {
        $this->authorizeOwner($experience->seeker_profile_id);
        $experience->delete();
        return back()->with('success', 'Riwayat karier berhasil dihapus.');
    }

    public function destroyEducation(Education $education)
    {
        $this->authorizeOwner($education->seeker_profile_id);
        $education->delete();
        return back()->with('success', 'Riwayat pendidikan berhasil dihapus.');
    }

    private function resolveProfile($user): SeekerProfile
    {
        return SeekerProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['is_public' => true]
        );
    }

    private function normalizeSkillLevel(string $level): ?string
    {
        $normalized = strtolower(trim($level));
        $aliases = array_flip(array_map('strtolower', self::SKILL_LEVEL_LABELS));

        if (array_key_exists($normalized, self::SKILL_LEVEL_LABELS)) {
            return $normalized;
        }

        return $aliases[$normalized] ?? null;
    }

    // Helper method untuk cek kepemilikan data
    private function authorizeOwner($profileId)
    {
        if ($profileId !== $this->resolveProfile(Auth::user())->id) {
            abort(403, 'Aksi tidak diizinkan.');
        }
    }
}