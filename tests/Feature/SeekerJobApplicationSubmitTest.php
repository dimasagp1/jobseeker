<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\ReferenceType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeekerJobApplicationSubmitTest extends TestCase
{
    use RefreshDatabase;

    private function createApplyFixture(): array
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
            'slug' => 'team-rd-test',
            'description' => 'Deskripsi',
            'status' => 'published',
            'deadline' => now()->addDays(14),
        ]);

        $seeker = User::factory()->create([
            'role' => 'seeker',
            'is_active' => true,
            'avatar' => 'avatars/seeker.png',
        ]);
        $seeker->seekerProfile()->create([
            'summary' => 'Berpengalaman di R&D.',
            'resume_path' => 'resumes/existing.pdf',
            'resume_filename' => 'existing.pdf',
            'is_public' => true,
        ]);

        $refType = ReferenceType::firstOrCreate(
            ['slug' => 'atasan-sebelumnya'],
            ['name' => 'Atasan Sebelumnya', 'is_active' => true]
        );

        return [$seeker, $job, $refType];
    }

    private function basePayload(int $referenceTypeId): array
    {
        return [
            'use_existing_resume' => '1',
            'q1' => 'Ya',
            'q2' => 'Ya',
            'q3' => 'Ya',
            'q4' => 'Ya',
            'q5' => '7000000',
            'q6' => '8',
            'q7' => 'Riset produk herbal',
            'q8' => 'Formulasi',
            'q9' => 'Fleksibel',
            'q10' => 'Inovatif',
            'q11' => 'Terbuka menerima masukan',
            'q12' => 'Diskusi berbasis data',
            'q13' => 'Tertarik visi perusahaan',
            'q14' => 'R&D Lead',
            'q15' => now()->addDays(7)->toDateString(),
            'references' => [
                [
                    'reference_type_id' => $referenceTypeId,
                    'full_name' => 'Budi Santoso',
                    'relationship' => 'Mantan Manager',
                    'whatsapp_number' => '081234567890',
                    'email' => 'budi@example.com',
                ],
            ],
        ];
    }

    public function test_apply_page_renders_with_reference_types(): void
    {
        [$seeker, $job] = $this->createApplyFixture();

        $this->actingAs($seeker)
            ->get(route('seeker.jobs.apply.form', $job))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Jobs/Apply')
                ->where('job.id', $job->id)
                ->has('referenceTypes', 1)
            );
    }

    public function test_seeker_can_submit_application_using_existing_resume(): void
    {
        Mail::fake();
        [$seeker, $job, $refType] = $this->createApplyFixture();

        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), $this->basePayload($refType->id))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('seeker.applications.index'));

        $this->assertDatabaseHas('job_applications', [
            'job_id' => $job->id,
            'user_id' => $seeker->id,
            'cv_path' => 'resumes/existing.pdf',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('job_application_references', [
            'reference_type_id' => $refType->id,
            'full_name' => 'Budi Santoso',
            'whatsapp_number' => '081234567890',
        ]);
    }

    public function test_unchecking_existing_resume_requires_uploaded_resume_file(): void
    {
        Mail::fake();
        Storage::fake('public');
        [$seeker, $job, $refType] = $this->createApplyFixture();

        $payload = $this->basePayload($refType->id);
        $payload['use_existing_resume'] = '0';

        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), $payload)
            ->assertSessionHasErrors('resume');

        $payload['resume'] = UploadedFile::fake()->create('cv-baru.pdf', 120, 'application/pdf');

        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('seeker.applications.index'));

        $this->assertSame(1, JobApplication::where('user_id', $seeker->id)->count());
    }
}
