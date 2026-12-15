<?php

namespace Tests\Feature;

use App\Mail\ApplicationStatusUpdatedMail;
use App\Mail\TestConnectionMail;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Services\EmailSettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('Driver pdo_sqlite tidak aktif pada environment ini.');
        }

        Cache::forget('global_site_settings');
    }

    protected function tearDown(): void
    {
        Cache::forget('global_site_settings');
        parent::tearDown();
    }

    protected function makeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    public function test_email_settings_routes_require_superadmin_role(): void
    {
        foreach (['admin.email-settings.index', 'admin.email-settings.update', 'admin.email-settings.test'] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Missing route: {$routeName}");
            $this->assertContains('role:superadmin', $route->gatherMiddleware());
        }

        $superadmin = $this->makeUser('superadmin');
        $admin = $this->makeUser('admin');
        $seeker = $this->makeUser('seeker');

        $this->actingAs($superadmin)
            ->get(route('admin.email-settings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/Email')
                ->has('emailSettings')
                ->has('templates.statuses')
                ->has('placeholders')
            );

        $this->actingAs($admin)
            ->get(route('admin.email-settings.index'))
            ->assertForbidden();

        $this->actingAs($seeker)
            ->get(route('admin.email-settings.index'))
            ->assertForbidden();
    }

    public function test_superadmin_can_save_gmail_app_password_encrypted_and_apply_runtime_config(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $defaults = EmailSettingsService::defaultTemplates();

        $payload = [
            'mail_enabled' => true,
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'hrd.rekrutmen@gmail.com',
            'mail_password' => 'abcd efgh ijkl mnop',
            'clear_mail_password' => false,
            'mail_from_address' => 'hrd.rekrutmen@gmail.com',
            'mail_from_name' => 'Tim HRD HerbaTech',
            'mail_reply_to_address' => 'reply.hrd@herbatech.co.id',
            'templates' => $defaults,
        ];

        $this->actingAs($superadmin)
            ->post(route('admin.email-settings.update'), $payload)
            ->assertRedirect(route('admin.email-settings.index'))
            ->assertSessionHas('success');

        $company = Company::firstOrFail();

        $this->assertTrue($company->mail_enabled);
        $this->assertSame('smtp.gmail.com', $company->mail_host);
        $this->assertSame(587, $company->mail_port);
        $this->assertSame('hrd.rekrutmen@gmail.com', $company->mail_from_address);

        // Password must be encrypted at rest and never stored as plaintext
        $rawPassword = $company->getRawOriginal('mail_password');
        $this->assertNotEmpty($rawPassword);
        $this->assertNotSame('abcd efgh ijkl mnop', $rawPassword);
        $this->assertNotSame('abcdefghijklmnop', $rawPassword);
        $this->assertSame('abcdefghijklmnop', EmailSettingsService::decryptPassword($company));

        // Password must never leak in serialized model or Inertia page response
        $this->assertArrayNotHasKey('mail_password', $company->toArray());
        $response = $this->actingAs($superadmin)->get(route('admin.email-settings.index'));
        $response->assertOk();
        $response->assertDontSee('abcdefghijklmnop');
        $response->assertDontSee('abcd efgh ijkl mnop');

        // Runtime config should be applied properly
        EmailSettingsService::applyRuntimeMailConfig($company);
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertSame('hrd.rekrutmen@gmail.com', config('mail.mailers.smtp.username'));
        $this->assertSame('abcdefghijklmnop', config('mail.mailers.smtp.password'));
        $this->assertSame('hrd.rekrutmen@gmail.com', config('mail.from.address'));
        $this->assertSame('Tim HRD HerbaTech', config('mail.from.name'));

        // Updating without entering a new password preserves existing encrypted password
        $payload['mail_password'] = '';
        $payload['mail_port'] = 465;
        $payload['mail_encryption'] = 'ssl';
        $this->actingAs($superadmin)
            ->post(route('admin.email-settings.update'), $payload)
            ->assertRedirect(route('admin.email-settings.index'));

        $company->refresh();
        $this->assertSame('abcdefghijklmnop', EmailSettingsService::decryptPassword($company));
        EmailSettingsService::applyRuntimeMailConfig($company);
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));

        // Clearing password removes it
        $payload['clear_mail_password'] = true;
        $this->actingAs($superadmin)
            ->post(route('admin.email-settings.update'), $payload)
            ->assertRedirect(route('admin.email-settings.index'));

        $company->refresh();
        $this->assertNull(EmailSettingsService::decryptPassword($company));
    }

    public function test_custom_email_templates_render_in_application_status_mail(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $templates = EmailSettingsService::defaultTemplates();
        $templates['greeting'] = 'Halo Kandidat Hebat {nama_pelamar},';
        $templates['statuses']['interview']['subject'] = 'Wawancara Khusus {posisi} ({no_registrasi})';
        $templates['statuses']['interview']['title'] = 'Jadwal Interview Final';
        $templates['statuses']['interview']['body'] = 'Selamat {nama_pelamar}, Anda diundang interview di {nama_perusahaan} untuk posisi {posisi}.';

        $this->actingAs($superadmin)
            ->post(route('admin.email-settings.update'), [
                'mail_enabled' => false,
                'mail_mailer' => 'smtp',
                'mail_host' => 'smtp.gmail.com',
                'mail_port' => 587,
                'mail_encryption' => 'tls',
                'mail_username' => '',
                'mail_password' => '',
                'clear_mail_password' => false,
                'mail_from_address' => 'hrd@herbatech.co.id',
                'mail_from_name' => 'HRD HerbaTech',
                'mail_reply_to_address' => 'balas@herbatech.co.id',
                'templates' => $templates,
            ])
            ->assertRedirect(route('admin.email-settings.index'));

        Cache::forget('global_site_settings');
        $company = Company::firstOrFail();

        $applicant = new User(['name' => 'Siti Aminah', 'email' => 'siti@example.com', 'role' => 'seeker']);
        $job = new Job(['title' => 'Product Designer']);
        $application = new JobApplication(['status' => 'interview']);
        $application->id = 42;
        $application->created_at = now();
        $application->setRelation('user', $applicant);
        $application->setRelation('job', $job);

        $mailable = new ApplicationStatusUpdatedMail($application, 'Datang pukul 10.00 WIB.');

        $envelope = $mailable->envelope();
        $this->assertSame('Wawancara Khusus Product Designer (#APP-00042)', $envelope->subject);
        $this->assertCount(1, $envelope->replyTo);
        $this->assertSame('balas@herbatech.co.id', $envelope->replyTo[0]->address);

        $html = $mailable->render();
        $this->assertStringContainsString('Halo Kandidat Hebat Siti Aminah,', $html);
        $this->assertStringContainsString('Jadwal Interview Final', $html);
        $this->assertStringContainsString("Selamat Siti Aminah, Anda diundang interview di {$company->company_name} untuk posisi Product Designer.", $html);
        $this->assertStringContainsString('Datang pukul 10.00 WIB.', $html);
    }

    public function test_superadmin_can_send_test_email(): void
    {
        Mail::fake();
        $superadmin = $this->makeUser('superadmin');

        $company = Company::first() ?? Company::create([
            'company_name' => 'HerbaTech Job Portal',
            'company_email' => 'hr@herbatech.co.id',
            'is_active' => true,
        ]);

        $company->update([
            'mail_enabled' => false,
            'mail_mailer' => 'smtp',
        ]);
        Cache::forget('global_site_settings');

        $this->actingAs($superadmin)
            ->post(route('admin.email-settings.test'), [
                'test_email' => 'penerima.tes@example.com',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(TestConnectionMail::class, function (TestConnectionMail $mail) {
            return $mail->hasTo('penerima.tes@example.com');
        });
    }
}
