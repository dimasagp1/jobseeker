<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\PsychologicalTestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PsychologicalTestsFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createApplicationFixture(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $company = Company::create([
            'user_id' => $admin->id,
            'company_name' => 'PT HerbaTech',
            'company_email' => 'hr@herbatech.test',
            'is_verified' => true,
        ]);
        $category = JobCategory::create(['name' => 'R&D', 'slug' => 'rd', 'is_active' => true]);
        $location = JobLocation::create(['name' => 'Purbalingga', 'slug' => 'purbalingga', 'is_active' => true]);

        $job = Job::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Team Research and Development',
            'slug' => 'team-rd-psy',
            'description' => 'Deskripsi',
            'status' => 'published',
            'deadline' => now()->addDays(14),
        ]);

        $seeker = User::factory()->create(['role' => 'seeker', 'is_active' => true]);
        $application = JobApplication::create([
            'job_id' => $job->id,
            'user_id' => $seeker->id,
            'cv_path' => 'resumes/test.pdf',
            'status' => JobApplication::STATUS_TEST_INVITED,
        ]);

        return [$seeker, $application];
    }

    public function test_disc_msdt_and_papi_start_pages_load_all_seeded_questions(): void
    {
        [$seeker, $application] = $this->createApplicationFixture();

        $this->actingAs($seeker)
            ->get(route('seeker.disc.start', $application))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/DiscTest')
                ->has('questions', 24)
                ->has('questions.0.options', 4)
            );

        $this->actingAs($seeker)
            ->get(route('seeker.msdt.start', $application))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/BinaryChoiceTest')
                ->where('testType', 'msdt')
                ->has('questions', 64)
            );

        $this->actingAs($seeker)
            ->get(route('seeker.papi.start', $application))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Tests/BinaryChoiceTest')
                ->where('testType', 'papi')
                ->has('questions', 90)
            );
    }

    public function test_seeker_can_submit_disc_test_and_save_score_and_interpretation(): void
    {
        [$seeker, $application] = $this->createApplicationFixture();

        $this->actingAs($seeker)->get(route('seeker.disc.start', $application))->assertOk();
        $result = PsychologicalTestResult::where('job_application_id', $application->id)
            ->where('test_type', 'disc')
            ->firstOrFail();

        $answers = [];
        for ($i = 1; $i <= 24; $i++) {
            $answers[$i] = ['p' => '1', 'k' => '2'];
        }

        $this->actingAs($seeker)
            ->post(route('seeker.disc.submit', $result->id), ['answers' => $answers])
            ->assertRedirect(route('seeker.disc.completed', $application));

        $result->refresh();
        $this->assertSame('completed', $result->status);
        $this->assertIsArray($result->final_score);
        $this->assertNotEmpty($result->interpretation);
    }
}
