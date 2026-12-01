<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\KraepelinTest;
use App\Models\PsychologicalTestResult;
use App\Models\User;
use App\Services\PsychologicalReportFormatter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAndThemeFoundationTest extends TestCase
{
    public function test_company_routes_are_removed(): void
    {
        $this->assertFalse(Route::has('company.dashboard'));
        $this->assertFalse(Route::has('company.jobs.index'));
        $this->assertFalse(Route::has('company.applications.index'));
        $this->assertFalse(Route::has('admin.companies.index'));
    }

    public function test_superadmin_and_admin_rbac_middleware_are_configured(): void
    {
        $locationsRoute = Route::getRoutes()->getByName('admin.locations.index');
        $referencesRoute = Route::getRoutes()->getByName('admin.reference-types.index');
        $themeRoute = Route::getRoutes()->getByName('admin.theme.update');
        $usersRoute = Route::getRoutes()->getByName('admin.users.index');
        $categoriesRoute = Route::getRoutes()->getByName('admin.categories.index');
        $settingsRoute = Route::getRoutes()->getByName('admin.settings.index');
        $reportsUsersRoute = Route::getRoutes()->getByName('admin.reports.users');

        $this->assertContains('role:superadmin,admin', $locationsRoute->gatherMiddleware());
        $this->assertContains('role:superadmin,admin', $referencesRoute->gatherMiddleware());
        $this->assertContains('role:superadmin,admin', $themeRoute->gatherMiddleware());

        $this->assertContains('role:superadmin', $usersRoute->gatherMiddleware());
        $this->assertContains('role:superadmin', $categoriesRoute->gatherMiddleware());
        $this->assertContains('role:superadmin', $settingsRoute->gatherMiddleware());
        $this->assertContains('role:superadmin', $reportsUsersRoute->gatherMiddleware());
    }

    public function test_user_model_role_helpers(): void
    {
        $superadmin = new User(['role' => 'superadmin']);
        $admin = new User(['role' => 'admin']);
        $seeker = new User(['role' => 'seeker']);

        $this->assertTrue($superadmin->isSuperAdmin());
        $this->assertTrue($superadmin->isStaff());
        $this->assertFalse($superadmin->isAdmin());

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isStaff());
        $this->assertFalse($admin->isSuperAdmin());

        $this->assertTrue($seeker->isSeeker());
        $this->assertFalse($seeker->isStaff());
        $this->assertFalse(method_exists($seeker, 'isCompany'));
    }

    public function test_auth_inertia_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-page');
        $this->get('/register')->assertOk()->assertSee('data-page');
        $this->get('/forgot-password')->assertOk()->assertSee('data-page');
    }

    public function test_company_model_supports_theme_settings(): void
    {
        $company = new Company();
        $this->assertContains('theme_palette', $company->getFillable());
        $this->assertContains('default_theme_mode', $company->getFillable());
    }

    public function test_psychological_formatter_and_all_five_pdf_templates_render_cleanly(): void
    {
        $user = new User(['name' => 'Raka Pratama', 'email' => 'raka@test.com', 'role' => 'seeker']);
        $job = new Job(['title' => 'Senior Software Engineer']);
        $application = new JobApplication(['status' => 'test_completed', 'notes' => 'Kandidat potensial']);
        $application->id = 99;
        $application->setRelation('user', $user);
        $application->setRelation('job', $job);

        $siteSettings = new Company([
            'company_name' => 'PT HerbaTech Utama',
            'theme_palette' => 'emerald',
        ]);

        $kraepelin = new KraepelinTest([
            'panker' => 16.4,
            'tianker' => 4,
            'janker' => 5,
            'ganker' => 1.2,
            'total_correct' => 816,
            'total_answered' => 820,
            'results_chart' => array_fill(0, 50, 16),
            'completed_at' => now(),
        ]);
        $kraepelin->id = 10;

        $disc = new PsychologicalTestResult([
            'test_type' => 'disc',
            'status' => 'completed',
            'final_score' => ['D' => 12, 'I' => 4, 'S' => 6, 'C' => 14],
            'interpretation' => 'Analitis dan terstruktur.',
            'completed_at' => now(),
        ]);
        $disc->id = 11;

        $msdt = new PsychologicalTestResult([
            'test_type' => 'msdt',
            'status' => 'completed',
            'final_score' => ['TO' => 3.4, 'RO' => 3.1, 'E' => 3.5, 'style' => 'Executive'],
            'interpretation' => 'Pemimpin efektif.',
            'completed_at' => now(),
        ]);
        $msdt->id = 12;

        $papi = new PsychologicalTestResult([
            'test_type' => 'papi',
            'status' => 'completed',
            'final_score' => ['G' => 8, 'L' => 7, 'I' => 7, 'T' => 6, 'V' => 7, 'S' => 6, 'R' => 7, 'D' => 8, 'C' => 8, 'E' => 6, 'N' => 8, 'A' => 7, 'P' => 6, 'X' => 5, 'B' => 6, 'O' => 5, 'Z' => 6, 'K' => 5, 'F' => 7, 'W' => 7],
            'interpretation' => 'Pekerja keras dan terorganisir.',
            'completed_at' => now(),
        ]);
        $papi->id = 13;

        $this->assertEquals('Direkomendasikan (Fit)', PsychologicalReportFormatter::formatKraepelin($kraepelin, $application)['verdict']['label']);
        $this->assertEquals('CD', PsychologicalReportFormatter::formatDisc($disc, $application)['combo']);
        $this->assertEquals('Executive', PsychologicalReportFormatter::formatMsdt($msdt, $application)['style']);
        $this->assertCount(20, PsychologicalReportFormatter::formatPapi($papi, $application)['items']);

        $logoBase64 = null;
        $views = [
            ['pdf.psychological.kraepelin_pdf', ['application' => $application, 'test' => $kraepelin, 'siteSettings' => $siteSettings, 'logoBase64' => $logoBase64]],
            ['pdf.psychological.disc_pdf', ['application' => $application, 'discResult' => $disc, 'siteSettings' => $siteSettings, 'logoBase64' => $logoBase64]],
            ['pdf.psychological.msdt_pdf', ['application' => $application, 'msdtResult' => $msdt, 'siteSettings' => $siteSettings, 'logoBase64' => $logoBase64]],
            ['pdf.psychological.papi_pdf', ['application' => $application, 'papiResult' => $papi, 'siteSettings' => $siteSettings, 'logoBase64' => $logoBase64]],
            ['pdf.psychological.all_psychological_pdf', ['application' => $application, 'kraepelinTest' => $kraepelin, 'discResult' => $disc, 'msdtResult' => $msdt, 'papiResult' => $papi, 'siteSettings' => $siteSettings, 'logoBase64' => $logoBase64]],
        ];

        foreach ($views as [$viewName, $data]) {
            $binary = Pdf::loadView($viewName, $data)->setPaper('a4', 'portrait')->output();
            $this->assertStringStartsWith('%PDF-', $binary, "Failed rendering PDF: {$viewName}");
        }
    }

    public function test_seeker_routes_and_vue_pages_exist(): void
    {
        $routes = [
            'seeker.dashboard' => 'Seeker/Dashboard.vue',
            'seeker.jobs.index' => 'Seeker/Jobs/Index.vue',
            'seeker.jobs.show' => 'Seeker/Jobs/Show.vue',
            'seeker.jobs.apply.form' => 'Seeker/Jobs/Apply.vue',
            'seeker.applications.index' => 'Seeker/Applications/Index.vue',
            'seeker.applications.show' => 'Seeker/Applications/Show.vue',
            'seeker.saved-jobs.index' => 'Seeker/SavedJobs/Index.vue',
            'seeker.profile.edit' => 'Seeker/Profile/Edit.vue',
        ];

        foreach ($routes as $routeName => $vuePage) {
            $this->assertTrue(Route::has($routeName), "Missing route: {$routeName}");
            $this->assertFileExists(
                resource_path("js/Pages/{$vuePage}"),
                "Missing Vue page: {$vuePage}"
            );
        }
    }

    public function test_psychological_vue_pages_and_custom_error_views_exist(): void
    {
        $psychPages = [
            'Seeker/Tests/KraepelinInstructions.vue',
            'Seeker/Tests/KraepelinTest.vue',
            'Seeker/Tests/Instructions.vue',
            'Seeker/Tests/DiscTest.vue',
            'Seeker/Tests/BinaryChoiceTest.vue',
            'Seeker/Tests/Completed.vue',
        ];

        foreach ($psychPages as $page) {
            $this->assertFileExists(resource_path("js/Pages/{$page}"), "Missing psychological Vue page: {$page}");
        }

        foreach (['403', '404', '419', '500', 'layout'] as $errView) {
            $this->assertFileExists(resource_path("views/errors/{$errView}.blade.php"));
        }

        $this->get('/halaman-yang-tidak-ada-xyz')->assertStatus(404)->assertSee('Halaman Tidak Ditemukan');
    }
}
