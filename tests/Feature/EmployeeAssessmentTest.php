<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\PsychologicalTestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmployeeAssessmentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('Driver pdo_sqlite tidak aktif pada environment ini.');
        }
    }

    public function test_admin_hr_and_superadmin_can_access_assessments_while_seeker_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $seeker = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        $this->actingAs($seeker)
            ->get(route('admin.assessments.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.assessments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Assessments/Index'));

        $this->actingAs($superadmin)
            ->get(route('admin.assessments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Assessments/Index'));
    }

    public function test_admin_can_create_new_employee_and_open_psychotest_in_one_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $email = 'karyawan-' . Str::lower(Str::random(6)) . '@example.com';

        $response = $this->actingAs($admin)
            ->post(route('admin.assessments.store'), [
                'mode' => 'new',
                'name' => 'Rudi Hartono',
                'email' => $email,
                'password' => 'Herba2026',
                'phone' => '081234567890',
                'current_job' => 'Operator Produksi',
                'assessment_title' => 'Evaluasi Karyawan Lama 2026',
                'required_tests' => ['disc', 'papi'],
                'test_access_enabled' => true,
                'notes' => 'Harap dikerjakan sebelum Jumat sore.',
            ]);

        $response->assertRedirect(route('admin.assessments.index'))
            ->assertSessionHas('created_credentials', function ($cred) use ($email) {
                return ($cred['email'] ?? null) === $email
                    && ($cred['password'] ?? null) === 'Herba2026'
                    && ($cred['assessment_title'] ?? null) === 'Evaluasi Karyawan Lama 2026';
            });

        $employee = User::where('email', $email)->firstOrFail();
        $this->assertSame('seeker', $employee->role);
        $this->assertTrue($employee->is_internal_employee);
        $this->assertNotNull($employee->email_verified_at);

        $session = JobApplication::where('user_id', $employee->id)->firstOrFail();
        $this->assertTrue($session->isInternalAssessment());
        $this->assertNull($session->job_id);
        $this->assertNull($session->cv_path);
        $this->assertSame(['disc', 'papi'], $session->getEffectiveRequiredTests());
        $this->assertTrue($session->isTestAccessOpen());

        // Dashboard menyesuaikan khusus Karyawan Internal (tanpa lowongan/lamaran)
        $this->actingAs($employee)
            ->get(route('seeker.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Dashboard')
                ->where('auth.user.is_internal_employee', true)
                ->where('auth.user.has_assessment_menu', true)
                ->where('auth.user.active_assessments_count', 1)
                ->where('isInternalEmployee', true)
                ->where('internalSummary.openSessions', 1)
                ->where('internalSummary.modulesCompleted', 0)
                ->where('internalSummary.modulesTotal', 2)
                ->where('internalSummary.currentJob', 'Operator Produksi')
                ->has('internalSessions', 1)
                ->has('recentApplications', 0)
                ->has('featuredJobs', 0)
            );

        // Route Lowongan, Lamaran & Tersimpan dialihkan untuk Karyawan Internal
        $this->actingAs($employee)->get(route('seeker.jobs.index'))->assertRedirect(route('seeker.assessments.index'));
        $this->actingAs($employee)->get(route('seeker.applications.index'))->assertRedirect(route('seeker.assessments.index'));
        $this->actingAs($employee)->get(route('seeker.saved-jobs.index'))->assertRedirect(route('seeker.assessments.index'));

        // Karyawan langsung melihat menu Psikotes & hanya modul DISC + PAPI
        $this->actingAs($employee)
            ->get(route('seeker.assessments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Assessments/Index')
                ->where('auth.user.is_internal_employee', true)
                ->where('auth.user.has_assessment_menu', true)
                ->where('auth.user.active_assessments_count', 1)
                ->where('sessions.0.id', $session->id)
                ->where('sessions.0.is_internal_assessment', true)
                ->where('sessions.0.title', 'Evaluasi Karyawan Lama 2026')
                ->has('sessions.0.modules', 2)
                ->where('sessions.0.modules.0.key', 'disc')
                ->where('sessions.0.modules.0.can_start', true)
                ->where('sessions.0.modules.1.key', 'papi')
                ->where('sessions.0.modules.1.can_start', true)
            );

        // Modul yang diizinkan (DISC) dapat dibuka
        $this->actingAs($employee)
            ->get(route('seeker.disc.instructions', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/Instructions')
                ->where('application.job_title', 'Evaluasi Karyawan Lama 2026')
            );

        // Modul yang TIDAK diizinkan (Kraepelin / MSDT) diblokir backend
        $this->actingAs($employee)
            ->get(route('seeker.kraepelin.instructions', $session))
            ->assertRedirect(route('seeker.assessments.index'))
            ->assertSessionHas('error');

        $this->actingAs($employee)
            ->get(route('seeker.msdt.instructions', $session))
            ->assertRedirect(route('seeker.assessments.index'))
            ->assertSessionHas('error');

        // Sesi internal TIDAK masuk ke tabel Data Lamaran Rekrutmen
        $this->actingAs($admin)
            ->get(route('admin.applications.index', ['search' => $email]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Index')
                ->has('applications.data', 0)
            );

        // Namun halaman Review Hasil & PDF dapat dibuka oleh Admin
        $this->actingAs($admin)
            ->get(route('admin.applications.show', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Show')
                ->where('application.is_internal_assessment', true)
                ->where('application.job.title', 'Evaluasi Karyawan Lama 2026')
            );
    }

    public function test_admin_can_lock_unlock_expire_and_reset_employee_assessment(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        // Sebelum diizinkan Admin, menu Psikotes tidak tampil
        $this->actingAs($employee)
            ->get(route('seeker.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.has_assessment_menu', false)
                ->where('testInvitation', null)
            );

        // Admin membuka akses untuk akun terdaftar & menandai sebagai Karyawan Internal (Opsi A)
        $this->actingAs($admin)
            ->post(route('admin.assessments.store'), [
                'mode' => 'existing',
                'user_id' => $employee->id,
                'is_internal_employee' => true,
                'assessment_title' => 'Promosi Supervisor QC',
                'required_tests' => ['disc'],
                'test_access_enabled' => true,
            ])
            ->assertRedirect(route('admin.assessments.index'));

        $employee->refresh();
        $this->assertTrue($employee->is_internal_employee);

        $session = JobApplication::internalAssessment()->where('user_id', $employee->id)->firstOrFail();

        // Admin mengunci akses → menu tetap tampil dengan status Terkunci, badge 0, dan akses tes diblokir
        $this->actingAs($admin)
            ->post(route('admin.assessments.toggle-access', $session))
            ->assertRedirect();

        $session->refresh();
        $this->assertFalse($session->test_access_enabled);

        $this->actingAs($employee)
            ->get(route('seeker.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.is_internal_employee', true)
                ->where('auth.user.has_assessment_menu', true)
                ->where('auth.user.active_assessments_count', 0)
                ->where('testInvitation', null)
                ->where('blockedSession.id', $session->id)
                ->where('blockedSession.test_access_enabled', false)
            );

        $this->actingAs($employee)
            ->get(route('seeker.assessments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sessions.0.test_access_enabled', false)
                ->where('sessions.0.modules.0.can_start', false)
            );

        $this->actingAs($employee)
            ->get(route('seeker.disc.start', $session))
            ->assertRedirect(route('seeker.assessments.index'))
            ->assertSessionHas('error');

        // Admin buka lagi tapi set deadline sudah lewat → tetap diblokir
        $this->actingAs($admin)
            ->put(route('admin.assessments.update', $session), [
                'assessment_title' => 'Promosi Supervisor QC',
                'required_tests' => ['disc'],
                'test_access_enabled' => true,
                'test_expires_at' => now()->subHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $this->actingAs($employee)
            ->get(route('seeker.disc.instructions', $session))
            ->assertRedirect(route('seeker.assessments.index'))
            ->assertSessionHas('error');

        // Perpanjang deadline + simulasikan DISC selesai, lalu Admin reset modul DISC
        $this->actingAs($admin)
            ->put(route('admin.assessments.update', $session), [
                'assessment_title' => 'Promosi Supervisor QC',
                'required_tests' => ['disc'],
                'test_access_enabled' => true,
                'test_expires_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        PsychologicalTestResult::create([
            'job_application_id' => $session->id,
            'user_id' => $employee->id,
            'test_type' => 'disc',
            'status' => 'completed',
            'started_at' => now()->subMinutes(10),
            'completed_at' => now(),
        ]);
        $session->update(['status' => JobApplication::STATUS_TEST_COMPLETED]);

        $this->actingAs($admin)
            ->post(route('admin.assessments.reset-tests', $session), [
                'modules' => ['disc'],
            ])
            ->assertRedirect();

        $session->refresh();
        $this->assertSame(JobApplication::STATUS_TEST_INVITED, $session->status);
        $this->assertTrue($session->test_access_enabled);
        $this->assertDatabaseMissing('psychological_test_results', [
            'job_application_id' => $session->id,
            'test_type' => 'disc',
        ]);

        // Setelah direset, karyawan dapat mengakses DISC kembali
        $this->actingAs($employee)
            ->get(route('seeker.disc.instructions', $session))
            ->assertOk();
    }
}

