<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TestConnectionMail;
use App\Models\Company;
use App\Services\EmailSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class EmailSettingController extends Controller
{
    protected function resolveCompany(): Company
    {
        $company = Company::first();

        if (!$company) {
            $company = Company::create([
                'company_name' => 'HerbaTech Job Portal',
                'company_email' => 'hr@herbatech.co.id',
                'industry' => 'Healthcare & Technology',
                'theme_palette' => 'emerald',
                'default_theme_mode' => 'light',
                'is_active' => true,
            ]);
        }

        return $company;
    }

    public function index(): Response
    {
        $company = $this->resolveCompany();

        return Inertia::render('Admin/Settings/Email', [
            'emailSettings' => [
                'mail_enabled' => (bool) $company->mail_enabled,
                'mail_mailer' => $company->mail_mailer ?: 'smtp',
                'mail_host' => $company->mail_host ?: 'smtp.gmail.com',
                'mail_port' => (int) ($company->mail_port ?: 587),
                'mail_encryption' => $company->mail_encryption ?: 'tls',
                'mail_username' => $company->mail_username ?? '',
                'has_mail_password' => EmailSettingsService::decryptPassword($company) !== null,
                'mail_from_address' => $company->mail_from_address ?? '',
                'mail_from_name' => $company->mail_from_name ?: ($company->company_name ?? ''),
                'mail_reply_to_address' => $company->mail_reply_to_address ?? '',
                'company_name' => $company->company_name ?? '',
            ],
            'templates' => EmailSettingsService::mergedTemplates($company),
            'defaultTemplates' => EmailSettingsService::defaultTemplates(),
            'placeholders' => EmailSettingsService::availablePlaceholders(),
            'envFallback' => [
                'mailer' => (string) config('mail.default', 'log'),
                'host' => (string) config('mail.mailers.smtp.host', ''),
                'port' => (string) config('mail.mailers.smtp.port', ''),
                'from_address' => (string) config('mail.from.address', ''),
                'from_name' => (string) config('mail.from.name', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $this->resolveCompany();

        $rules = [
            'mail_enabled' => ['required', 'boolean'],
            'mail_mailer' => ['required', 'string', 'in:smtp,log'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', 'string', 'in:tls,ssl,none'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'clear_mail_password' => ['nullable', 'boolean'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'mail_reply_to_address' => ['nullable', 'email', 'max:255'],
            'templates' => ['required', 'array'],
            'templates.greeting' => ['required', 'string', 'max:255'],
            'templates.intro' => ['required', 'string', 'max:2000'],
            'templates.cta_label' => ['required', 'string', 'max:120'],
            'templates.closing' => ['required', 'string', 'max:1000'],
            'templates.signature_name' => ['required', 'string', 'max:255'],
            'templates.footer_note' => ['required', 'string', 'max:500'],
            'templates.statuses' => ['required', 'array'],
        ];

        foreach (EmailSettingsService::STATUS_KEYS as $statusKey) {
            $rules["templates.statuses.{$statusKey}.subject"] = ['required', 'string', 'max:255'];
            $rules["templates.statuses.{$statusKey}.title"] = ['required', 'string', 'max:255'];
            $rules["templates.statuses.{$statusKey}.body"] = ['required', 'string', 'max:5000'];
        }

        if ($request->boolean('mail_enabled') && $request->input('mail_mailer') === 'smtp') {
            $rules['mail_host'] = ['required', 'string', 'max:255'];
            $rules['mail_port'] = ['required', 'integer', 'min:1', 'max:65535'];
            $rules['mail_username'] = ['required', 'string', 'max:255'];
            $rules['mail_from_address'] = ['required', 'email', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'mail_host.required' => 'SMTP Host wajib diisi saat mode SMTP aktif.',
            'mail_port.required' => 'SMTP Port wajib diisi saat mode SMTP aktif.',
            'mail_username.required' => 'Akun Email / Username SMTP wajib diisi saat mode SMTP aktif.',
            'mail_from_address.required' => 'Alamat Email Pengirim wajib diisi saat mode SMTP aktif.',
            'mail_from_address.email' => 'Format Alamat Email Pengirim tidak valid.',
            'mail_reply_to_address.email' => 'Format Alamat Reply-To tidak valid.',
        ]);

        $sanitizedStatuses = [];
        foreach (EmailSettingsService::STATUS_KEYS as $statusKey) {
            $sanitizedStatuses[$statusKey] = [
                'subject' => trim((string) $validated['templates']['statuses'][$statusKey]['subject']),
                'title' => trim((string) $validated['templates']['statuses'][$statusKey]['title']),
                'body' => trim((string) $validated['templates']['statuses'][$statusKey]['body']),
            ];
        }

        $sanitizedTemplates = [
            'greeting' => trim((string) $validated['templates']['greeting']),
            'intro' => trim((string) $validated['templates']['intro']),
            'cta_label' => trim((string) $validated['templates']['cta_label']),
            'closing' => trim((string) $validated['templates']['closing']),
            'signature_name' => trim((string) $validated['templates']['signature_name']),
            'footer_note' => trim((string) $validated['templates']['footer_note']),
            'statuses' => $sanitizedStatuses,
        ];

        $updatePayload = [
            'mail_enabled' => (bool) $validated['mail_enabled'],
            'mail_mailer' => $validated['mail_mailer'],
            'mail_host' => $validated['mail_host'] ? trim($validated['mail_host']) : null,
            'mail_port' => $validated['mail_port'] ? (int) $validated['mail_port'] : null,
            'mail_encryption' => $validated['mail_encryption'] ?? 'tls',
            'mail_username' => $validated['mail_username'] ? trim($validated['mail_username']) : null,
            'mail_from_address' => $validated['mail_from_address'] ? trim($validated['mail_from_address']) : null,
            'mail_from_name' => $validated['mail_from_name'] ? trim($validated['mail_from_name']) : null,
            'mail_reply_to_address' => $validated['mail_reply_to_address'] ? trim($validated['mail_reply_to_address']) : null,
            'mail_templates' => $sanitizedTemplates,
        ];

        if ($request->boolean('clear_mail_password')) {
            $updatePayload['mail_password'] = null;
        } elseif (isset($validated['mail_password']) && trim((string) $validated['mail_password']) !== '') {
            $updatePayload['mail_password'] = EmailSettingsService::encryptPassword(
                (string) $validated['mail_password'],
                $updatePayload['mail_host']
            );
        }

        $company->update($updatePayload);
        Cache::forget('global_site_settings');

        $freshCompany = $company->fresh();
        EmailSettingsService::applyRuntimeMailConfig($freshCompany);

        return redirect()->route('admin.email-settings.index')
            ->with('success', 'Pengaturan email pengirim, App Password, dan template pesan berhasil disimpan.');
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ], [
            'test_email.required' => 'Alamat email tujuan tes wajib diisi.',
            'test_email.email' => 'Format alamat email tujuan tes tidak valid.',
        ]);

        $company = $this->resolveCompany()->fresh();
        EmailSettingsService::applyRuntimeMailConfig($company);

        if ($company->mail_enabled && $company->mail_mailer === 'smtp') {
            if (!EmailSettingsService::decryptPassword($company)) {
                return back()->with('error', 'App Password / SMTP Password belum tersimpan. Isi dan simpan terlebih dahulu sebelum mengirim email tes.');
            }
        }

        $mailerUsed = (string) config('mail.default', 'log');
        $senderEmail = (string) config('mail.from.address', 'hello@example.com');

        try {
            Mail::to($validated['test_email'])->send(new TestConnectionMail($company, $senderEmail, $mailerUsed));

            if ($mailerUsed === 'log') {
                return back()->with('success', "Email tes dicatat ke log sistem (mailer: LOG). Aktifkan mode SMTP & simpan untuk mengirim ke inbox {$validated['test_email']}.");
            }

            return back()->with('success', "Email tes berhasil dikirim ke {$validated['test_email']} dari {$senderEmail}.");
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email tes admin: ' . $e->getMessage());

            $hint = '';
            $msg = $e->getMessage();
            if (str_contains($msg, '535') || stripos($msg, 'Username and Password not accepted') !== false || stripos($msg, 'BadCredentials') !== false) {
                $hint = ' Pastikan 2-Step Verification aktif dan gunakan Google App Password 16 karakter (bukan password login akun Gmail biasa).';
            }

            return back()->with('error', 'Gagal mengirim email tes: ' . $msg . $hint);
        }
    }
}
