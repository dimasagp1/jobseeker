<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class EmailSettingsService
{
    public const STATUS_KEYS = [
        'pending',
        'reviewed',
        'shortlisted',
        'test_invited',
        'test_in_progress',
        'test_completed',
        'interview',
        'accepted',
        'rejected',
    ];

    public static function getSiteCompany(): ?Company
    {
        try {
            return Cache::remember('global_site_settings', 1440, function () {
                return Company::first();
            });
        } catch (\Throwable) {
            return null;
        }
    }

    public static function availablePlaceholders(): array
    {
        return [
            ['token' => '{nama_pelamar}', 'description' => 'Nama lengkap pelamar'],
            ['token' => '{posisi}', 'description' => 'Judul posisi / lowongan yang dilamar'],
            ['token' => '{nama_perusahaan}', 'description' => 'Nama perusahaan / portal'],
            ['token' => '{no_registrasi}', 'description' => 'Nomor registrasi lamaran (mis. #APP-00012)'],
            ['token' => '{tanggal_lamar}', 'description' => 'Tanggal & jam pengajuan lamaran'],
            ['token' => '{tenggat_tes}', 'description' => 'Batas waktu pengerjaan psikotes (WIB)'],
            ['token' => '{status}', 'description' => 'Label status lamaran saat ini'],
        ];
    }

    public static function defaultTemplates(): array
    {
        return [
            'greeting' => 'Kepada Yth. {nama_pelamar},',
            'intro' => 'Sehubungan dengan proses penerimaan karyawan di {nama_perusahaan}, berikut kami sampaikan pembaruan terbaru atas lamaran yang Anda ajukan:',
            'cta_label' => 'Lihat Detail Lamaran di Portal',
            'closing' => 'Atas perhatian dan kerja sama Anda, kami ucapkan terima kasih.',
            'signature_name' => 'Tim Rekrutmen & HRD',
            'footer_note' => 'Email ini dikirim otomatis oleh sistem rekrutmen. Mohon tidak membalas langsung email ini.',
            'statuses' => [
                'pending' => [
                    'label' => 'Lamaran Diterima Sistem',
                    'subject' => 'Konfirmasi Lamaran Kerja: {posisi} - {nama_perusahaan}',
                    'title' => 'Tahap Penerimaan Dokumen',
                    'body' => 'Seluruh data profil, kuesioner pra-seleksi, dan berkas lamaran Anda telah tercatat di sistem kami dan sedang menunggu verifikasi awal oleh Tim HRD (estimasi 1–3 hari kerja).',
                ],
                'reviewed' => [
                    'label' => 'Dalam Tahap Evaluasi HRD',
                    'subject' => 'Update Lamaran: Ditinjau - {posisi}',
                    'title' => 'Tahap Evaluasi Berkas & Kualifikasi',
                    'body' => 'Curriculum Vitae (CV), kuesioner, dan pengalaman Anda sedang ditinjau oleh Tim Rekrutmen dan user terkait untuk menilai kesesuaian kualifikasi.',
                ],
                'shortlisted' => [
                    'label' => 'Lolos Seleksi Berkas',
                    'subject' => 'Selamat! Anda Lolos Seleksi Berkas - {posisi}',
                    'title' => 'Lolos Seleksi Kualifikasi Berkas',
                    'body' => 'Selamat! Kualifikasi Anda dinyatakan memenuhi syarat pada tahap seleksi berkas. Tim Rekrutmen akan segera mengirimkan jadwal asesmen atau wawancara berikutnya.',
                ],
                'test_invited' => [
                    'label' => 'Undangan Tes Asesmen & Psikotes',
                    'subject' => 'Undangan Tes Seleksi (Psikotes) - {posisi}',
                    'title' => 'Undangan Tes Asesmen & Psikotes Online',
                    'body' => 'Anda diundang mengikuti rangkaian psikotes online (Kraepelin, DISC, MSDT, dan PAPI Kostick). Mohon selesaikan seluruh modul sebelum tenggat waktu: {tenggat_tes}. Siapkan komputer/laptop dengan koneksi internet stabil dan masuk ke akun portal Anda untuk memulai.',
                ],
                'test_in_progress' => [
                    'label' => 'Sedang Pelaksanaan Tes',
                    'subject' => 'Status Tes Seleksi: Sedang Dikerjakan - {posisi}',
                    'title' => 'Pelaksanaan Tes Asesmen Sedang Berlangsung',
                    'body' => 'Sesi tes asesmen online Anda sedang berlangsung. Pastikan seluruh subtes diselesaikan sebelum batas waktu berakhir ({tenggat_tes}).',
                ],
                'test_completed' => [
                    'label' => 'Tes Asesmen Selesai',
                    'subject' => 'Tes Seleksi Selesai: Terima Kasih - {posisi}',
                    'title' => 'Tes Asesmen Selesai Dikerjakan',
                    'body' => 'Terima kasih telah menyelesaikan rangkaian tes asesmen online. Hasil tes Anda sedang dievaluasi oleh Tim Rekrutmen dan HRD kami.',
                ],
                'interview' => [
                    'label' => 'Undangan Wawancara Kerja',
                    'subject' => 'Undangan Wawancara Kerja - {posisi}',
                    'title' => 'Undangan Wawancara Kerja',
                    'body' => 'Selamat! Anda lolos ke tahap Wawancara Kerja. Mohon perhatikan jadwal, lokasi, atau tautan rapat pada catatan Tim HRD di bawah ini.',
                ],
                'accepted' => [
                    'label' => 'Diterima Bekerja (Accepted)',
                    'subject' => 'Selamat! Anda Diterima Kerja di {nama_perusahaan}',
                    'title' => 'Selamat! Anda Diterima Bekerja',
                    'body' => 'Berdasarkan evaluasi menyeluruh dari rangkaian seleksi, Anda dinyatakan diterima bekerja untuk posisi {posisi} di {nama_perusahaan}. Tim HRD akan segera menghubungi Anda terkait Offering Letter dan tahap onboarding.',
                ],
                'rejected' => [
                    'label' => 'Belum Lolos Seleksi',
                    'subject' => 'Pemberitahuan Hasil Seleksi - {posisi}',
                    'title' => 'Pemberitahuan Hasil Seleksi',
                    'body' => 'Terima kasih atas waktu dan partisipasi Anda dalam proses rekrutmen kami. Saat ini kami belum dapat melanjutkan lamaran Anda ke tahap berikutnya. Profil Anda tetap tersimpan untuk peluang karier lain yang sesuai di masa mendatang.',
                ],
            ],
        ];
    }

    public static function mergedTemplates(?Company $company): array
    {
        $defaults = self::defaultTemplates();
        $saved = is_array($company?->mail_templates) ? $company->mail_templates : [];

        $merged = [
            'greeting' => self::nonEmptyString($saved['greeting'] ?? null, $defaults['greeting']),
            'intro' => self::nonEmptyString($saved['intro'] ?? null, $defaults['intro']),
            'cta_label' => self::nonEmptyString($saved['cta_label'] ?? null, $defaults['cta_label']),
            'closing' => self::nonEmptyString($saved['closing'] ?? null, $defaults['closing']),
            'signature_name' => self::nonEmptyString($saved['signature_name'] ?? null, $defaults['signature_name']),
            'footer_note' => self::nonEmptyString($saved['footer_note'] ?? null, $defaults['footer_note']),
            'statuses' => [],
        ];

        $savedStatuses = is_array($saved['statuses'] ?? null) ? $saved['statuses'] : [];

        foreach ($defaults['statuses'] as $key => $def) {
            $custom = is_array($savedStatuses[$key] ?? null) ? $savedStatuses[$key] : [];
            $merged['statuses'][$key] = [
                'label' => $def['label'],
                'subject' => self::nonEmptyString($custom['subject'] ?? null, $def['subject']),
                'title' => self::nonEmptyString($custom['title'] ?? null, $def['title']),
                'body' => self::nonEmptyString($custom['body'] ?? null, $def['body']),
            ];
        }

        return $merged;
    }

    public static function renderText(string $template, array $variables): string
    {
        return strtr($template, $variables);
    }

    public static function normalizePassword(string $password, ?string $host = null): string
    {
        $trimmed = trim($password);
        $isGmailHost = $host !== null && str_contains(strtolower($host), 'gmail');
        $isGoogleAppPasswordFormat = (bool) preg_match('/^[a-zA-Z]{4}(\s+[a-zA-Z]{4}){3}$/', $trimmed);

        if ($isGoogleAppPasswordFormat || $isGmailHost) {
            return preg_replace('/\s+/', '', $trimmed) ?? $trimmed;
        }

        return $password;
    }

    public static function encryptPassword(string $password, ?string $host = null): string
    {
        return Crypt::encryptString(self::normalizePassword($password, $host));
    }

    public static function decryptPassword(?Company $company): ?string
    {
        $raw = $company?->getRawOriginal('mail_password') ?? $company?->mail_password;
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function applyRuntimeMailConfig(?Company $company, bool $forceApply = false): void
    {
        if (!$company) {
            return;
        }

        if (!$forceApply && !$company->mail_enabled) {
            return;
        }

        $mailer = in_array($company->mail_mailer, ['smtp', 'log'], true)
            ? $company->mail_mailer
            : 'smtp';

        Config::set('mail.default', $mailer);

        if ($mailer === 'smtp') {
            $host = trim((string) ($company->mail_host ?: 'smtp.gmail.com'));
            $port = (int) ($company->mail_port ?: 587);
            $encryption = strtolower(trim((string) ($company->mail_encryption ?? 'tls')));
            $username = trim((string) ($company->mail_username ?? ''));
            $password = self::decryptPassword($company);

            $scheme = match ($encryption) {
                'ssl', 'smtps' => 'smtps',
                default => 'smtp',
            };

            Config::set('mail.mailers.smtp.host', $host);
            Config::set('mail.mailers.smtp.port', $port);
            Config::set('mail.mailers.smtp.scheme', $scheme);
            Config::set('mail.mailers.smtp.username', $username !== '' ? $username : null);
            Config::set('mail.mailers.smtp.password', $password);

            if ($encryption === 'none' || $encryption === '') {
                Config::set('mail.mailers.smtp.auto_tls', false);
            } else {
                Config::set('mail.mailers.smtp.auto_tls', true);
            }
        }

        $fromAddress = trim((string) ($company->mail_from_address ?: $company->mail_username ?: ''));
        $fromName = trim((string) ($company->mail_from_name ?: $company->company_name ?: config('app.name', 'Portal Rekrutmen')));

        if ($fromAddress !== '') {
            Config::set('mail.from.address', $fromAddress);
        }
        if ($fromName !== '') {
            Config::set('mail.from.name', $fromName);
        }

        try {
            Mail::purge('smtp');
            Mail::purge('log');
        } catch (\Throwable) {
            // Mail manager may not be resolved yet during early boot
        }
    }

    protected static function nonEmptyString(mixed $value, string $fallback): string
    {
        if (!is_string($value)) {
            return $fallback;
        }

        return trim($value) !== '' ? $value : $fallback;
    }
}
