<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\KraepelinTest;
use App\Models\PsychologicalTestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PsychologicalTestPracticePrepTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('Driver pdo_sqlite tidak aktif pada environment ini.');
        }
    }

    public function test_all_psychological_practice_components_exist(): void
    {
        $components = [
            'Tests/TestPrepStepper.vue',
            'Tests/ResumeTestBanner.vue',
            'Tests/PracticeKraepelin.vue',
            'Tests/PracticeDisc.vue',
            'Tests/PracticeBinaryChoice.vue',
        ];

        foreach ($components as $component) {
            $this->assertFileExists(
                resource_path("js/Components/{$component}"),
                "Komponen latihan tidak ditemukan: {$component}"
            );
        }
    }

    public function test_instructions_pages_do_not_start_timer_and_expose_resume_props_when_in_progress(): void
    {
        $seeker = User::factory()->create([
            'role' => 'seeker',
            'is_active' => true,
            'is_internal_employee' => true,
            'email_verified_at' => now(),
        ]);

        $session = JobApplication::create([
            'user_id' => $seeker->id,
            'application_type' => JobApplication::TYPE_INTERNAL_ASSESSMENT,
            'assessment_title' => 'Simulasi Latihan 4 Modul',
            'required_tests' => ['kraepelin', 'disc', 'msdt', 'papi'],
            'status' => JobApplication::STATUS_TEST_INVITED,
            'test_access_enabled' => true,
        ]);

        // 1. Sebelum mulai: isInProgress harus false & belum ada record tes yang dibuat
        $this->actingAs($seeker)
            ->get(route('seeker.kraepelin.instructions', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/KraepelinInstructions')
                ->where('isInProgress', false)
            );

        foreach (['disc', 'msdt', 'papi'] as $type) {
            $this->actingAs($seeker)
                ->get(route("seeker.{$type}.instructions", $session))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Seeker/Tests/Instructions')
                    ->where('testType', $type)
                    ->where('isInProgress', false)
                    ->where('remainingSeconds', null)
                );
        }

        $this->assertDatabaseMissing('kraepelin_tests', ['job_application_id' => $session->id]);
        $this->assertDatabaseMissing('psychological_test_results', ['job_application_id' => $session->id]);

        // 2. Setelah masuk /start (simulasi tes sedang berjalan): instructions mengirim isInProgress = true
        $this->actingAs($seeker)->get(route('seeker.kraepelin.start', $session))->assertOk();
        $this->actingAs($seeker)->get(route('seeker.disc.start', $session))->assertOk();
        $this->actingAs($seeker)->get(route('seeker.msdt.start', $session))->assertOk();
        $this->actingAs($seeker)->get(route('seeker.papi.start', $session))->assertOk();

        $this->assertTrue(KraepelinTest::where('job_application_id', $session->id)->whereNull('completed_at')->exists());
        $this->assertSame(3, PsychologicalTestResult::where('job_application_id', $session->id)->where('status', 'in_progress')->count());

        $this->actingAs($seeker)
            ->get(route('seeker.kraepelin.instructions', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/KraepelinInstructions')
                ->where('isInProgress', true)
            );

        $expectedMaxSeconds = [
            'disc' => 15 * 60,
            'msdt' => 30 * 60,
            'papi' => 30 * 60,
        ];

        foreach ($expectedMaxSeconds as $type => $maxSec) {
            $this->actingAs($seeker)
                ->get(route("seeker.{$type}.instructions", $session))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Seeker/Tests/Instructions')
                    ->where('testType', $type)
                    ->where('isInProgress', true)
                    ->where('remainingSeconds', fn ($sec) => is_int($sec) && $sec > 0 && $sec <= $maxSec)
                );
        }
    }

    public function test_csrf_refresh_and_kraepelin_autosave_preserve_draft_and_enforce_ownership(): void
    {
        // Guest mendapat 401 JSON pada endpoint refresh-csrf
        $this->getJson(route('seeker.session.refresh-csrf'))
            ->assertUnauthorized();

        $seeker = User::factory()->create([
            'role' => 'seeker',
            'is_active' => true,
            'is_internal_employee' => true,
            'email_verified_at' => now(),
        ]);

        $otherSeeker = User::factory()->create([
            'role' => 'seeker',
            'is_active' => true,
            'is_internal_employee' => true,
            'email_verified_at' => now(),
        ]);

        $session = JobApplication::create([
            'user_id' => $seeker->id,
            'application_type' => JobApplication::TYPE_INTERNAL_ASSESSMENT,
            'assessment_title' => 'Pengujian Autosave Kraepelin',
            'required_tests' => ['kraepelin'],
            'status' => JobApplication::STATUS_TEST_INVITED,
            'test_access_enabled' => true,
        ]);

        // Authenticated seeker bisa menyegarkan token CSRF
        $this->actingAs($seeker)
            ->getJson(route('seeker.session.refresh-csrf'))
            ->assertOk()
            ->assertJsonStructure(['status', 'csrf_token'])
            ->assertJsonPath('status', 'ok');

        // Mulai Kraepelin → properti autoSaveUrl & refreshCsrfUrl tersedia
        $this->actingAs($seeker)
            ->get(route('seeker.kraepelin.start', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/KraepelinTest')
                ->has('autoSaveUrl')
                ->has('refreshCsrfUrl')
                ->where('savedAnswers', [])
            );

        $test = KraepelinTest::where('job_application_id', $session->id)->firstOrFail();

        // Seeker lain ditolak (403)
        $this->actingAs($otherSeeker)
            ->postJson(route('seeker.kraepelin.autosave', $test->id), [
                'answers' => ['0-0' => '5'],
            ])
            ->assertForbidden();

        // Seeker pemilik berhasil autosave tanpa menandai tes selesai
        $draft = ['0-0' => '2', '0-1' => '6', '1-0' => '4'];
        $this->actingAs($seeker)
            ->postJson(route('seeker.kraepelin.autosave', $test->id), [
                'answers' => $draft,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('saved_count', 3)
            ->assertJsonStructure(['status', 'saved_count', 'csrf_token']);

        $test->refresh();
        $this->assertNull($test->completed_at);
        $this->assertSame(3, $test->total_answered);
        $this->assertSame($draft, $test->answers);

        // Reload halaman start mengembalikan savedAnswers dari database
        $this->actingAs($seeker)
            ->get(route('seeker.kraepelin.start', $session))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/KraepelinTest')
                ->where('savedAnswers', $draft)
            );
    }
}
