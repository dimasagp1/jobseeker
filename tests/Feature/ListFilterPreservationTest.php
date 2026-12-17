<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListFilterPreservationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('Driver pdo_sqlite tidak aktif pada environment ini.');
        }
    }

    public function test_admin_applications_index_preserves_view_and_filter_props(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.applications.index', [
                'search' => 'budi',
                'status' => 'shortlisted',
                'view' => 'kanban',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Applications/Index')
                ->where('filters.search', 'budi')
                ->where('filters.status', 'shortlisted')
                ->where('filters.view', 'kanban')
            );
    }

    public function test_admin_job_update_redirects_back_to_safe_filtered_return_url(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $company = Company::create([
            'user_id' => $admin->id,
            'company_name' => 'Filter Co ' . Str::random(4),
            'company_email' => 'hr-' . Str::lower(Str::random(6)) . '@example.com',
            'is_verified' => true,
        ]);
        $category = JobCategory::firstOrCreate(['slug' => 'cat-filter-test'], ['name' => 'Cat Filter Test', 'is_active' => true]);
        $location = JobLocation::firstOrCreate(['slug' => 'loc-filter-test'], ['name' => 'Loc Filter Test', 'is_active' => true]);

        $job = Job::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'QA Engineer',
            'slug' => 'qa-engineer-' . Str::lower(Str::random(6)),
            'description' => 'Deskripsi pekerjaan QA.',
            'status' => 'draft',
            'work_setting' => 'on_site',
            'job_type' => 'full_time',
            'experience_level' => '1',
            'vacancy' => 1,
        ]);

        $payload = [
            'company_id' => $company->id,
            'title' => 'QA Engineer Senior',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'work_setting' => 'hybrid',
            'description' => 'Deskripsi pekerjaan QA senior.',
            'salary_type' => 'monthly',
            'salary_currency' => 'IDR',
            'job_type' => 'full_time',
            'experience_level' => '2',
            'vacancy' => 1,
            'status' => 'draft',
            'return_url' => '/admin/jobs?status=draft&search=QA',
        ];

        $this->actingAs($admin)
            ->put(route('admin.jobs.update', $job), $payload)
            ->assertRedirect('/admin/jobs?status=draft&search=QA');

        // External / invalid return_url harus ditolak dan fallback ke route index
        $payload['return_url'] = 'https://evil.example.com/admin/jobs?status=draft';
        $this->actingAs($admin)
            ->put(route('admin.jobs.update', $job), $payload)
            ->assertRedirect(route('admin.jobs.index'));
    }

    public function test_admin_job_destroy_preserves_filtered_referer_query(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $company = Company::create([
            'user_id' => $admin->id,
            'company_name' => 'Referer Co ' . Str::random(4),
            'company_email' => 'ref-' . Str::lower(Str::random(6)) . '@example.com',
            'is_verified' => true,
        ]);
        $category = JobCategory::firstOrCreate(['slug' => 'cat-ref-del'], ['name' => 'Cat Ref Del', 'is_active' => true]);
        $location = JobLocation::firstOrCreate(['slug' => 'loc-ref-del'], ['name' => 'Loc Ref Del', 'is_active' => true]);

        $job = Job::create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Operator Gudang',
            'slug' => 'operator-gudang-' . Str::lower(Str::random(6)),
            'description' => 'Deskripsi.',
            'status' => 'closed',
        ]);

        $filteredReferer = url('/admin/jobs?status=closed&search=Operator');

        $this->actingAs($admin)
            ->from($filteredReferer)
            ->delete(route('admin.jobs.destroy', $job))
            ->assertRedirect('/admin/jobs?status=closed&search=Operator');
    }
}
