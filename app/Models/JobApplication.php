<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobApplication extends Model
{
    use HasFactory;

    // --- KONSTANTA TIPE & MODUL ---
    const TYPE_RECRUITMENT = 'recruitment';
    const TYPE_INTERNAL_ASSESSMENT = 'internal_assessment';
    const ALL_TEST_MODULES = ['kraepelin', 'disc', 'msdt', 'papi'];

    // --- KONSTANTA STATUS ---
    const STATUS_PENDING = 'pending';
    const STATUS_REVIEWED = 'reviewed';
    const STATUS_SHORTLISTED = 'shortlisted';
    const STATUS_TEST_INVITED = 'test_invited';
    const STATUS_TEST_IN_PROGRESS = 'test_in_progress';
    const STATUS_TEST_COMPLETED = 'test_completed';
    const STATUS_INTERVIEW = 'interview';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'job_id',
        'user_id',
        'application_type',
        'assessment_title',
        'required_tests',
        'cv_path',
        'birth_date',
        'cover_letter',
        'cover_letter_path',
        'status',
        'test_access_enabled',
        'test_expires_at',
        'notes',
        'answers',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
        'answers' => 'array',
        'required_tests' => 'array',
        'test_access_enabled' => 'boolean',
        'test_expires_at' => 'datetime',
    ];

    public function scopeRecruitment($query)
    {
        return $query->where(function ($q) {
            $q->where('application_type', self::TYPE_RECRUITMENT)
                ->orWhereNull('application_type');
        });
    }

    public function scopeInternalAssessment($query)
    {
        return $query->where('application_type', self::TYPE_INTERNAL_ASSESSMENT);
    }

    public function isInternalAssessment(): bool
    {
        return $this->application_type === self::TYPE_INTERNAL_ASSESSMENT;
    }

    public function getDisplayTitleAttribute(): string
    {
        if ($this->isInternalAssessment()) {
            return $this->assessment_title ?: 'Psikotes Karyawan Internal';
        }

        return $this->job?->title ?? 'Lowongan Dihapus';
    }

    /**
     * Daftar modul psikotes efektif yang wajib dikerjakan pada sesi/lamaran ini.
     *
     * @return array<int, string>
     */
    public function getEffectiveRequiredTests(): array
    {
        $source = null;

        if (is_array($this->required_tests) && count($this->required_tests) > 0) {
            $source = $this->required_tests;
        } elseif (is_array($this->job?->required_tests) && count($this->job->required_tests) > 0) {
            $source = $this->job->required_tests;
        } else {
            $source = self::ALL_TEST_MODULES;
        }

        $normalized = array_values(array_intersect(
            self::ALL_TEST_MODULES,
            array_map(fn ($t) => strtolower(trim((string) $t)), $source)
        ));

        return count($normalized) > 0 ? $normalized : self::ALL_TEST_MODULES;
    }

    public function isTestExpired(): bool
    {
        return $this->test_expires_at !== null && now()->greaterThan($this->test_expires_at);
    }

    public function isTestAccessOpen(): bool
    {
        if ($this->test_access_enabled === false) {
            return false;
        }

        if (!in_array($this->status, [self::STATUS_TEST_INVITED, self::STATUS_TEST_IN_PROGRESS], true)) {
            return false;
        }

        return !$this->isTestExpired();
    }

    public function canAccessPsychologicalTest(string $testType): bool
    {
        if (!$this->isTestAccessOpen()) {
            return false;
        }

        return in_array(strtolower(trim($testType)), $this->getEffectiveRequiredTests(), true);
    }

    public function canSubmitPsychologicalTest(string $testType, ?\Carbon\Carbon $startedAt = null): bool
    {
        if ($this->test_access_enabled === false) {
            return false;
        }

        if (!in_array($this->status, [self::STATUS_TEST_INVITED, self::STATUS_TEST_IN_PROGRESS], true)) {
            return false;
        }

        if (!in_array(strtolower(trim($testType)), $this->getEffectiveRequiredTests(), true)) {
            return false;
        }

        if ($this->test_expires_at === null || now()->lessThanOrEqualTo($this->test_expires_at)) {
            return true;
        }

        // Toleransi singkat (maks 10 menit) khusus jika peserta sudah mulai sebelum batas waktu berakhir
        return $startedAt !== null
            && $startedAt->lessThanOrEqualTo($this->test_expires_at)
            && $this->test_expires_at->diffInMinutes(now()) <= 10;
    }

    public function getTestHubUrl(): string
    {
        return $this->isInternalAssessment()
            ? route('seeker.assessments.index')
            : route('seeker.applications.show', $this->id);
    }

    /**
     * Daftar modul psikotes yang ditugaskan lengkap dengan status penyelesaian dan URL.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildAssessmentModules(): array
    {
        $kraepelinDone = \Illuminate\Support\Facades\Schema::hasTable('kraepelin_tests')
            ? ($this->relationLoaded('kraepelinTest')
                ? ($this->kraepelinTest && $this->kraepelinTest->completed_at !== null)
                : $this->kraepelinTest()->whereNotNull('completed_at')->exists())
            : false;

        $completedTypes = \Illuminate\Support\Facades\Schema::hasTable('psychological_test_results')
            ? ($this->relationLoaded('psychologicalResults')
                ? $this->psychologicalResults->where('status', 'completed')->pluck('test_type')->map(fn ($t) => strtolower(trim((string) $t)))->all()
                : $this->psychologicalResults()->where('status', 'completed')->pluck('test_type')->map(fn ($t) => strtolower(trim((string) $t)))->all())
            : [];

        $doneMap = [
            'kraepelin' => (bool) $kraepelinDone,
            'disc' => in_array('disc', $completedTypes, true),
            'msdt' => in_array('msdt', $completedTypes, true),
            'papi' => in_array('papi', $completedTypes, true),
        ];

        $catalog = [
            'kraepelin' => [
                'name' => 'Tes Kraepelin',
                'desc' => 'Mengukur kecepatan, ketelitian, & konsistensi hitung (50 kolom).',
                'duration' => '~25 Menit',
                'url' => route('seeker.kraepelin.instructions', $this->id),
            ],
            'disc' => [
                'name' => 'Tes DISC',
                'desc' => 'Memetakan gaya perilaku dan komunikasi kerja (24 soal).',
                'duration' => '15 Menit',
                'url' => route('seeker.disc.instructions', $this->id),
            ],
            'msdt' => [
                'name' => 'Tes MSDT',
                'desc' => 'Mengukur gaya kepemimpinan dan pengambilan keputusan (64 soal).',
                'duration' => '30 Menit',
                'url' => route('seeker.msdt.instructions', $this->id),
            ],
            'papi' => [
                'name' => 'Tes PAPI Kostick',
                'desc' => 'Memetakan 20 dimensi peran & kebutuhan kerja (90 soal).',
                'duration' => '30 Menit',
                'url' => route('seeker.papi.instructions', $this->id),
            ],
        ];

        $modules = [];
        foreach ($this->getEffectiveRequiredTests() as $key) {
            if (!isset($catalog[$key])) {
                continue;
            }
            $completed = $doneMap[$key] ?? false;
            $modules[] = [
                'key' => $key,
                'name' => $catalog[$key]['name'],
                'desc' => $catalog[$key]['desc'],
                'duration' => $catalog[$key]['duration'],
                'completed' => $completed,
                'can_start' => !$completed && $this->canAccessPsychologicalTest($key),
                'url' => $catalog[$key]['url'],
            ];
        }

        return $modules;
    }

    public function getTestAccessBlockedReason(?string $testType = null): ?string
    {
        if ($this->test_access_enabled === false) {
            return 'Akses psikotes saat ini sedang dikunci oleh Admin HR.';
        }

        if ($this->isTestExpired()) {
            return 'Batas waktu pengerjaan psikotes untuk sesi ini telah berakhir.';
        }

        if ($this->status === self::STATUS_TEST_COMPLETED) {
            return 'Seluruh modul psikotes pada sesi ini sudah selesai dikerjakan.';
        }

        if (!in_array($this->status, [self::STATUS_TEST_INVITED, self::STATUS_TEST_IN_PROGRESS], true)) {
            return 'Akses psikotes belum dibuka oleh Admin HR.';
        }

        if ($testType !== null && !in_array(strtolower(trim($testType)), $this->getEffectiveRequiredTests(), true)) {
            return 'Modul psikotes ini tidak termasuk dalam paket asesmen yang diizinkan.';
        }

        return null;
    }

    public static function getAllStatuses(): array
    {
        return [
            self::STATUS_PENDING          => 'Menunggu Review',
            self::STATUS_REVIEWED         => 'Sedang Ditinjau',
            self::STATUS_SHORTLISTED      => 'Lolos Seleksi Berkas',
            self::STATUS_TEST_INVITED     => 'Undangan Tes',
            self::STATUS_TEST_IN_PROGRESS => 'Sedang Mengerjakan Tes',
            self::STATUS_TEST_COMPLETED   => 'Tes Selesai',
            self::STATUS_INTERVIEW        => 'Wawancara',
            self::STATUS_ACCEPTED         => 'Diterima',
            self::STATUS_REJECTED         => 'Ditolak',
        ];
    }

    /**
     * Mengecek apakah pelamar sudah menyelesaikan SEMUA tes yang diwajibkan oleh lowongan
     */
    public function allTestsCompleted(): bool
    {
        $requiredTests = $this->getEffectiveRequiredTests();

        if (empty($requiredTests) || !is_array($requiredTests)) {
            return false;
        }

        // Cek Kraepelin jika diwajibkan
        if (in_array('kraepelin', $requiredTests)) {
            $kraepelinDone = $this->relationLoaded('kraepelinTest')
                ? ($this->kraepelinTest && $this->kraepelinTest->completed_at !== null)
                : $this->kraepelinTest()->whereNotNull('completed_at')->exists();

            if (!$kraepelinDone) {
                return false;
            }
        }

        // Cek tes psikologi lainnya (DISC, MSDT, PAPI)
        $completedTypes = $this->relationLoaded('psychologicalResults')
            ? $this->psychologicalResults->where('status', 'completed')->pluck('test_type')->map(fn($t) => strtolower(trim($t)))->toArray()
            : $this->psychologicalResults()->where('status', 'completed')->pluck('test_type')->map(fn($t) => strtolower(trim($t)))->toArray();

        foreach ($requiredTests as $test) {
            $test = strtolower(trim($test));
            if ($test === 'kraepelin') continue;

            if (!in_array($test, $completedTypes)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Otomatis sinkronkan dan update status lamaran berdasarkan progres pengerjaan tes
     */
    public function checkAndUpdateTestStatus(): bool
    {
        $this->refresh();

        if ($this->allTestsCompleted()) {
            $this->update(['status' => self::STATUS_TEST_COMPLETED]);
            return true;
        } else {
            // Jika belum semua selesai, tapi sudah mulai mengerjakan salah satu tes
            $hasAnyProgress = $this->kraepelinTest()->exists() || $this->psychologicalResults()->exists();
            if ($hasAnyProgress && !in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_REJECTED, self::STATUS_INTERVIEW])) {
                $this->update(['status' => self::STATUS_TEST_IN_PROGRESS]);
            }
            return false;
        }
    }

    /**
     * Mendapatkan rincian progres pengerjaan tes untuk tampilan UI
     */
    public function getTestProgress(): array
    {
        $requiredTests = $this->getEffectiveRequiredTests();

        $totalRequired = count($requiredTests);
        if ($totalRequired === 0) {
            return [
                'completed' => 0,
                'total' => 0,
                'is_done' => true,
                'percent' => 100,
                'has_tests' => false,
            ];
        }

        $completedCount = 0;

        // Cek Kraepelin
        if (in_array('kraepelin', $requiredTests)) {
            $kraepelinDone = $this->relationLoaded('kraepelinTest')
                ? ($this->kraepelinTest && $this->kraepelinTest->completed_at !== null)
                : $this->kraepelinTest()->whereNotNull('completed_at')->exists();
            if ($kraepelinDone) {
                $completedCount++;
            }
        }

        // Cek Tes Psikologi (DISC, MSDT, PAPI)
        $completedPsyTypes = $this->relationLoaded('psychologicalResults')
            ? $this->psychologicalResults->where('status', 'completed')->pluck('test_type')->map(fn($t) => strtolower(trim($t)))->toArray()
            : $this->psychologicalResults()->where('status', 'completed')->pluck('test_type')->map(fn($t) => strtolower(trim($t)))->toArray();

        foreach ($requiredTests as $test) {
            $test = strtolower(trim($test));
            if ($test === 'kraepelin') continue;

            if (in_array($test, $completedPsyTypes)) {
                $completedCount++;
            }
        }

        $isDone = ($completedCount >= $totalRequired);
        $percent = $totalRequired > 0 ? round(($completedCount / $totalRequired) * 100) : 100;

        return [
            'completed' => $completedCount,
            'total' => $totalRequired,
            'is_done' => $isDone,
            'percent' => $percent,
            'has_tests' => true,
        ];
    }
    
    // --- RELATIONSHIPS ---

    public function kraepelinTest()
    {
        // Menggunakan latestOfMany() sudah sangat tepat untuk retake test
        return $this->hasOne(KraepelinTest::class)->latestOfMany();
    }

    public function psychologicalResults()
    {
        return $this->hasMany(PsychologicalTestResult::class);
    }

    public function references()
    {
        return $this->hasMany(JobApplicationReference::class);
    }

    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // --- ACCESSORS (UI Logic) ---

    // Menambahkan Label Status agar bisa dipanggil di Blade via $application->status_label
    public function getStatusLabelAttribute(): string
    {
        return self::getAllStatuses()[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING          => 'warning',
            self::STATUS_REVIEWED         => 'secondary',
            self::STATUS_SHORTLISTED      => 'info',
            self::STATUS_TEST_INVITED     => 'primary',
            self::STATUS_TEST_IN_PROGRESS => 'warning',
            self::STATUS_TEST_COMPLETED   => 'success',
            self::STATUS_INTERVIEW        => 'dark',
            self::STATUS_ACCEPTED         => 'success',
            self::STATUS_REJECTED         => 'danger',
            default                       => 'light',
        };
    }

    public function getStatusIconAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING          => 'fa-clock',
            self::STATUS_REVIEWED         => 'fa-eye',
            self::STATUS_SHORTLISTED      => 'fa-user-check',
            self::STATUS_TEST_INVITED     => 'fa-file-signature',
            self::STATUS_TEST_IN_PROGRESS => 'fa-spinner fa-spin',
            self::STATUS_TEST_COMPLETED   => 'fa-poll-h',
            self::STATUS_INTERVIEW        => 'fa-comments',
            self::STATUS_ACCEPTED         => 'fa-check-double',
            self::STATUS_REJECTED         => 'fa-times-circle',
            default                       => 'fa-info-circle',
        };
    }
}