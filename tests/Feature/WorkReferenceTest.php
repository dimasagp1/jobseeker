<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\ReferenceType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkReferenceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('Driver pdo_sqlite tidak aktif pada environment ini.');
        }
    }

    public function test_admin_can_manage_reference_types_and_non_admin_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $seeker = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        $this->actingAs($seeker)->get(route('admin.reference-types.index'))->assertForbidden();

        $this->actingAs($superadmin)
            ->get(route('admin.reference-types.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Master/CrudIndex'));

        $this->actingAs($admin)
            ->get(route('admin.reference-types.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Master/CrudIndex'));

        $uniqueName = 'Rekan Kerja Test ' . Str::random(5);
        $this->actingAs($admin)
            ->post(route('admin.reference-types.store'), [
                'name' => $uniqueName,
                'description' => 'Rekan satu tim di perusahaan sebelumnya',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.reference-types.index'));

        $created = ReferenceType::where('name', $uniqueName)->firstOrFail();
        $this->assertTrue($created->is_active);

        $updatedName = $uniqueName . ' Updated';
        $this->actingAs($admin)
            ->put(route('admin.reference-types.update', $created), [
                'name' => $updatedName,
                'description' => 'Diperbarui',
                'is_active' => false,
            ])
            ->assertRedirect(route('admin.reference-types.index'));

        $created->refresh();
        $this->assertSame($updatedName, $created->name);
        $this->assertFalse($created->is_active);

        $this->actingAs($admin)
            ->delete(route('admin.reference-types.destroy', $created))
            ->assertRedirect(route('admin.reference-types.index'));

        $this->assertDatabaseMissing('reference_types', ['id' => $created->id]);
    }

    public function test_apply_form_renders_only_active_reference_types_and_validates_references(): void
    {
        $activeType = ReferenceType::firstOrCreate(
            ['slug' => 'atasan-sebelumnya'],
            ['name' => 'Atasan Sebelumnya', 'is_active' => true]
        );
        $inactiveType = ReferenceType::create([
            'name' => 'Jenis Nonaktif ' . Str::random(5),
            'slug' => 'jenis-nonaktif-' . Str::lower(Str::random(6)),
            'is_active' => false,
        ]);

        [$seeker, $job] = $this->createSeekerAndJobFixture();

        $this->actingAs($seeker)
            ->get(route('seeker.jobs.apply.form', $job))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Jobs/Apply')
                ->where('referenceTypes', function ($types) use ($activeType, $inactiveType) {
                    $ids = collect($types)->pluck('id')->all();
                    return in_array($activeType->id, $ids, true) && !in_array($inactiveType->id, $ids, true);
                })
            );

        $basePayload = $this->baseQuestionnairePayload();

        // Gagal jika tanpa referensi
        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), $basePayload)
            ->assertSessionHasErrors(['references']);

        // Gagal jika memilih jenis referensi yang tidak aktif
        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), array_merge($basePayload, [
                'references' => [[
                    'reference_type_id' => $inactiveType->id,
                    'full_name' => 'Budi Santoso',
                    'relationship' => 'Supervisor',
                    'whatsapp_number' => '081234567890',
                    'email' => 'budi@example.com',
                ]],
            ]))
            ->assertSessionHasErrors(['references.0.reference_type_id']);

        // Gagal jika format WA & email tidak valid
        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), array_merge($basePayload, [
                'references' => [[
                    'reference_type_id' => $activeType->id,
                    'full_name' => 'Budi Santoso',
                    'relationship' => 'Supervisor',
                    'whatsapp_number' => '123',
                    'email' => 'bukan-email',
                ]],
            ]))
            ->assertSessionHasErrors([
                'references.0.whatsapp_number',
                'references.0.email',
            ]);
    }

    public function test_seeker_questionnaire_references_and_cover_letter_appear_for_admin_and_seeker(): void
    {
        Mail::fake();
        Storage::fake('public');

        $atasanType = ReferenceType::firstOrCreate(
            ['slug' => 'atasan-sebelumnya'],
            ['name' => 'Atasan Sebelumnya', 'is_active' => true]
        );
        $hrType = ReferenceType::create([
            'name' => 'HRD Sebelumnya ' . Str::random(4),
            'slug' => 'hrd-sebelumnya-' . Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        [$seeker, $job, $adminUser] = $this->createSeekerAndJobFixture(withAdmin: true);

        $payload = array_merge($this->baseQuestionnairePayload(), [
            'cover_letter_file' => UploadedFile::fake()->create('surat-lamaran.pdf', 120, 'application/pdf'),
            'references' => [
                [
                    'reference_type_id' => $atasanType->id,
                    'full_name' => 'Budi Santoso',
                    'relationship' => 'Manajer Operasional PT Maju Jaya',
                    'whatsapp_number' => '0812-3456-7890',
                    'email' => 'budi.santoso@majujaya.co.id',
                ],
                [
                    'reference_type_id' => $hrType->id,
                    'full_name' => 'Siti Aminah',
                    'relationship' => 'HR Manager PT Maju Jaya',
                    'whatsapp_number' => '+62 813-9999-0000',
                    'email' => 'siti.aminah@majujaya.co.id',
                ],
            ],
        ]);

        $this->actingAs($seeker)
            ->post(route('seeker.jobs.apply.submit', $job), $payload)
            ->assertRedirect(route('seeker.applications.index'));

        $application = JobApplication::where('user_id', $seeker->id)
            ->where('job_id', $job->id)
            ->firstOrFail();

        $this->assertCount(2, $application->references);
        $this->assertNotNull($application->cover_letter_path);
        $this->assertDatabaseHas('job_application_references', [
            'job_application_id' => $application->id,
            'reference_type_id' => $atasanType->id,
            'reference_type_name' => $atasanType->name,
            'full_name' => 'Budi Santoso',
            'whatsapp_number' => '081234567890',
        ]);

        // Pastikan jenis referensi yang sudah dipakai tidak bisa dihapus Admin
        $this->actingAs($adminUser)
            ->delete(route('admin.reference-types.destroy', $hrType))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('reference_types', ['id' => $hrType->id]);

        // Cek indikator kuesioner & jumlah referensi pada Admin Index
        $this->actingAs($adminUser)
            ->get(route('admin.applications.index', ['job_id' => $job->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Index')
                ->where('applications.data.0.id', $application->id)
                ->where('applications.data.0.questionnaire.has_answers', true)
                ->where('applications.data.0.questionnaire.answered', 16)
                ->where('applications.data.0.questionnaire.total', 16)
                ->where('applications.data.0.questionnaire.is_complete', true)
                ->where('applications.data.0.references_count', 2)
            );

        // Cek detail kuesioner, referensi (WA + Email), alamat domisili, dan file surat lamaran pada Admin Show
        $this->actingAs($adminUser)
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Show')
                ->where('application.has_cover_letter_file', true)
                ->where('application.cover_letter_is_pdf', true)
                ->where('application.candidate.address', 'Jl. Sudirman No. 10, RT 02/RW 03, Kec. Purbalingga, Kab. Purbalingga, Jawa Tengah')
                ->where('application.questionnaire.has_answers', true)
                ->where('application.questionnaire.answered', 16)
                ->where('application.questionnaire.total', 16)
                ->where('application.questionnaire.is_complete', true)
                ->where('application.questionnaire.readiness.4.display', 'Rp 7.000.000')
                ->where('application.questionnaire.readiness.5.display', '8 / 10')
                ->where('application.questionnaire.readiness.7.key', 'q16')
                ->where('application.questionnaire.readiness.7.display', 'Jl. Sudirman No. 10, RT 02/RW 03, Kec. Purbalingga, Kab. Purbalingga, Jawa Tengah')
                ->where('application.questionnaire.essays.0.display', 'Membangun sistem HRIS internal.')
                ->has('application.references', 2)
                ->where('application.references.0.full_name', 'Budi Santoso')
                ->where('application.references.0.type', 'Atasan Sebelumnya')
                ->where('application.references.0.relationship', 'Manajer Operasional PT Maju Jaya')
                ->where('application.references.0.whatsapp_number', '081234567890')
                ->where('application.references.0.whatsapp_url', 'https://wa.me/6281234567890')
                ->where('application.references.0.email', 'budi.santoso@majujaya.co.id')
                ->where('application.references.1.full_name', 'Siti Aminah')
                ->where('application.references.1.whatsapp_url', 'https://wa.me/6281399990000')
            );

        // Cek detail kuesioner & referensi pada Seeker Show
        $this->actingAs($seeker)
            ->get(route('seeker.applications.show', $application))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Applications/Show')
                ->where('application.questionnaire.has_answers', true)
                ->where('application.questionnaire.answered', 16)
                ->where('application.questionnaire.readiness.7.display', 'Jl. Sudirman No. 10, RT 02/RW 03, Kec. Purbalingga, Kab. Purbalingga, Jawa Tengah')
                ->has('application.references', 2)
                ->where('application.references.0.full_name', 'Budi Santoso')
                ->where('application.references.0.whatsapp_number', '081234567890')
            );
    }

    public function test_seeker_can_update_domicile_address_in_profile_and_it_prefills_apply_form(): void
    {
        [$seeker, $job, $adminUser] = $this->createSeekerAndJobFixture(withAdmin: true);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $address = 'Jl. Merdeka Barat No. 45, Kel. Bancar, Kec. Purbalingga, Jawa Tengah';

        $this->actingAs($seeker)
            ->patch(route('seeker.profile.update'), [
                'name' => $seeker->name,
                'phone' => '081234567890',
                'home_location_details' => 'Purbalingga, Jawa Tengah',
                'address' => $address,
                'date_of_birth' => '1998-05-12',
                'gender' => 'Laki-laki',
                'expected_salary' => '6500000',
                'about' => 'Ringkasan diri pelamar untuk verifikasi penuh di admin.',
            ])
            ->assertRedirect();

        $profile = $seeker->seekerProfile()->firstOrFail();
        $profile->experiences()->create([
            'job_title' => 'Staff QA',
            'company_name' => 'PT Herba Nusantara',
            'start_date' => '2022-01-01',
            'end_date' => '2024-06-01',
            'description' => 'Memastikan standar mutu produksi.',
        ]);
        $profile->educations()->create([
            'institution' => 'Universitas Jenderal Soedirman',
            'degree' => 'S1',
            'field_of_study' => 'Farmasi',
            'start_date' => '2016-08-01',
            'end_date' => '2020-07-01',
        ]);
        $profile->skills()->create([
            'skill_name' => 'GMP Compliance',
            'proficiency_level' => 'advanced',
        ]);

        $this->assertDatabaseHas('seeker_profiles', [
            'user_id' => $seeker->id,
            'home_location_details' => 'Purbalingga, Jawa Tengah',
            'address' => $address,
            'gender' => 'male',
        ]);

        $this->actingAs($seeker)
            ->get(route('seeker.profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Profile/Edit')
                ->where('profileData.address', $address)
            );

        $this->actingAs($seeker)
            ->get(route('seeker.jobs.apply.form', $job))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Jobs/Apply')
                ->where('applicant.address', $address)
            );

        // Pastikan seluruh profil pelamar tampil penuh di Admin Manajemen Pengguna (Users/Show)
        $this->actingAs($superadmin)
            ->get(route('admin.users.show', $seeker))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Show')
                ->where('candidate.phone', '081234567890')
                ->where('candidate.whatsapp_url', 'https://wa.me/6281234567890')
                ->where('candidate.city', 'Purbalingga, Jawa Tengah')
                ->where('candidate.address', $address)
                ->where('candidate.gender_label', 'Laki-laki')
                ->where('candidate.education_level', 'S1')
                ->where('candidate.expected_salary_formatted', 'Rp 6.500.000')
                ->where('candidate.summary', 'Ringkasan diri pelamar untuk verifikasi penuh di admin.')
                ->where('candidate.experiences.0.job_title', 'Staff QA')
                ->where('candidate.educations.0.institution', 'Universitas Jenderal Soedirman')
                ->where('candidate.skills.0.skill_name', 'GMP Compliance')
                ->where('candidate.skills.0.proficiency_level', 'Mahir')
            );

        // Pastikan profil lengkap juga tampil penuh di Admin Review Lamaran (Applications/Show)
        $app = JobApplication::create([
            'job_id' => $job->id,
            'user_id' => $seeker->id,
            'cv_path' => 'resumes/test-cv.pdf',
            'status' => 'pending',
        ]);

        $this->actingAs($adminUser)
            ->get(route('admin.applications.show', $app))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Show')
                ->where('application.candidate.gender_label', 'Laki-laki')
                ->where('application.candidate.education_level', 'S1')
                ->where('application.candidate.expected_salary_formatted', 'Rp 6.500.000')
                ->where('application.candidate.address', $address)
                ->where('application.candidate.experiences.0.job_title', 'Staff QA')
                ->where('application.candidate.educations.0.institution', 'Universitas Jenderal Soedirman')
                ->where('application.candidate.skills.0.proficiency_level', 'Mahir')
            );
    }

    public function test_legacy_application_with_partial_or_empty_questionnaire_renders_cleanly(): void
    {
        [$seeker, $job, $adminUser] = $this->createSeekerAndJobFixture(withAdmin: true);

        $legacyApplication = JobApplication::create([
            'job_id' => $job->id,
            'user_id' => $seeker->id,
            'cv_path' => 'resumes/legacy-cv.pdf',
            'answers' => ['q1' => 'Ya', 'q5' => '5000000'],
            'status' => 'pending',
        ]);

        $this->actingAs($adminUser)
            ->get(route('admin.applications.show', $legacyApplication))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Show')
                ->where('application.questionnaire.has_answers', true)
                ->where('application.questionnaire.answered', 2)
                ->where('application.questionnaire.is_complete', false)
                ->where('application.questionnaire.readiness.4.display', 'Rp 5.000.000')
                ->has('application.references', 0)
            );

        $emptyApplication = JobApplication::create([
            'job_id' => $job->id,
            'user_id' => User::factory()->create(['role' => 'seeker', 'is_active' => true])->id,
            'cv_path' => 'resumes/empty-cv.pdf',
            'answers' => null,
            'status' => 'pending',
        ]);

        $this->actingAs($adminUser)
            ->get(route('admin.applications.show', $emptyApplication))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Show')
                ->where('application.questionnaire.has_answers', false)
                ->where('application.questionnaire.answered', 0)
            );
    }

    private function createSeekerAndJobFixture(bool $withAdmin = false): array
    {
        $owner = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $company = Company::create([
            'user_id' => $owner->id,
            'company_name' => 'Test Company ' . Str::random(4),
            'company_email' => 'hr-' . Str::lower(Str::random(6)) . '@example.com',
            'is_verified' => true,
        ]);

        $category = JobCategory::firstOrCreate(
            ['slug' => 'test-cat-ref'],
            ['name' => 'Test Category Ref', 'is_active' => true]
        );
        $location = JobLocation::firstOrCreate(
            ['slug' => 'test-loc-ref'],
            ['name' => 'Test Location Ref', 'is_active' => true]
        );

        $job = Job::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Backend Engineer ' . Str::random(4),
            'slug' => 'backend-engineer-' . Str::lower(Str::random(8)),
            'description' => 'Deskripsi lowongan test',
            'status' => 'published',
            'deadline' => now()->addDays(14),
        ]);

        $seeker = User::factory()->create([
            'role' => 'seeker',
            'is_active' => true,
            'avatar' => 'avatars/test.png',
        ]);
        $seeker->seekerProfile()->create([
            'summary' => 'Berpengalaman membangun sistem web Laravel.',
            'resume_path' => 'resumes/test-cv.pdf',
            'is_public' => true,
        ]);

        if ($withAdmin) {
            $adminUser = User::factory()->create(['role' => 'admin', 'is_active' => true]);
            return [$seeker, $job, $adminUser];
        }

        return [$seeker, $job];
    }

    private function baseQuestionnairePayload(): array
    {
        return [
            'use_existing_resume' => '1',
            'q1' => 'Ya',
            'q2' => 'Ya',
            'q3' => 'Ya',
            'q4' => 'Ya',
            'q5' => '7000000',
            'q6' => '8',
            'q7' => 'Membangun sistem HRIS internal.',
            'q8' => 'Laravel & MySQL',
            'q9' => 'Kolaborasi Tim',
            'q10' => 'Transparan dan kolaboratif',
            'q11' => 'Menerima dengan terbuka untuk perbaikan.',
            'q12' => 'Berdiskusi berdasarkan data dan tujuan tim.',
            'q13' => 'Tertarik dengan visi perusahaan.',
            'q14' => 'Menjadi Tech Lead.',
            'q15' => now()->addDays(14)->toDateString(),
            'q16' => 'Jl. Sudirman No. 10, RT 02/RW 03, Kec. Purbalingga, Kab. Purbalingga, Jawa Tengah',
        ];
    }
}
