<?php

namespace App\Mail;

use App\Models\Company;
use App\Models\JobApplication;
use App\Services\EmailSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public JobApplication $application;
    public ?string $notes;

    public function __construct(JobApplication $application, ?string $notes = null)
    {
        $this->application = $application;
        $this->notes = $notes;
    }

    protected function resolveSiteCompany(): ?Company
    {
        return EmailSettingsService::getSiteCompany()
            ?? $this->application->job?->company;
    }

    protected function resolveContext(): array
    {
        $site = $this->resolveSiteCompany();
        $templates = EmailSettingsService::mergedTemplates($site);
        $status = (string) $this->application->status;
        $statusTemplate = $templates['statuses'][$status] ?? null;

        $jobTitle = $this->application->display_title ?? 'Posisi Pekerjaan';
        $companyName = $site?->company_name
            ?? $this->application->job?->company?->company_name
            ?? config('app.name', 'Portal Rekrutmen');
        $statusLabel = $statusTemplate['label'] ?? ucfirst(str_replace('_', ' ', $status));
        $registrationNumber = '#APP-' . str_pad((string) $this->application->id, 5, '0', STR_PAD_LEFT);
        $appliedAt = $this->application->created_at
            ? $this->application->created_at->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('d F Y, H:i') . ' WIB'
            : '-';
        $testExpiresAt = $this->application->test_expires_at
            ? $this->application->test_expires_at->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('d F Y, H:i') . ' WIB'
            : null;

        $variables = [
            '{nama_pelamar}' => $this->application->user?->name ?? 'Pelamar',
            '{posisi}' => $jobTitle,
            '{nama_perusahaan}' => $companyName,
            '{no_registrasi}' => $registrationNumber,
            '{tanggal_lamar}' => $appliedAt,
            '{tenggat_tes}' => $testExpiresAt ?? 'Tidak dibatasi waktu',
            '{status}' => $statusLabel,
        ];

        return [
            'site' => $site,
            'templates' => $templates,
            'statusTemplate' => $statusTemplate,
            'variables' => $variables,
            'jobTitle' => $jobTitle,
            'companyName' => $companyName,
            'statusLabel' => $statusLabel,
            'registrationNumber' => $registrationNumber,
            'appliedAt' => $appliedAt,
            'testExpiresAt' => $testExpiresAt,
        ];
    }

    public function envelope(): Envelope
    {
        $ctx = $this->resolveContext();
        $subjectTemplate = $ctx['statusTemplate']['subject']
            ?? 'Pembaruan Status Lamaran Kerja - {posisi}';

        $subject = EmailSettingsService::renderText($subjectTemplate, $ctx['variables']);

        $replyTo = [];
        $replyToAddress = trim((string) ($ctx['site']?->mail_reply_to_address ?? ''));
        if ($replyToAddress !== '') {
            $replyToName = trim((string) ($ctx['site']?->mail_from_name ?: $ctx['companyName']));
            $replyTo[] = new Address($replyToAddress, $replyToName);
        }

        return new Envelope(
            replyTo: $replyTo,
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $ctx = $this->resolveContext();
        $templates = $ctx['templates'];
        $variables = $ctx['variables'];

        $stageTitleTemplate = $ctx['statusTemplate']['title'] ?? 'Pembaruan Progres Seleksi';
        $stageBodyTemplate = $ctx['statusTemplate']['body'] ?? 'Status lamaran Anda telah diperbarui. Silakan masuk ke portal untuk melihat rincian terbaru.';

        return new Content(
            view: 'emails.applications.status_updated',
            with: [
                'site' => $ctx['site'],
                'jobTitle' => $ctx['jobTitle'],
                'companyName' => $ctx['companyName'],
                'registrationNumber' => $ctx['registrationNumber'],
                'appliedAt' => $ctx['appliedAt'],
                'testExpiresAt' => $ctx['testExpiresAt'],
                'statusLabel' => $ctx['statusLabel'],
                'renderedGreeting' => EmailSettingsService::renderText($templates['greeting'], $variables),
                'renderedIntro' => EmailSettingsService::renderText($templates['intro'], $variables),
                'renderedStageTitle' => EmailSettingsService::renderText($stageTitleTemplate, $variables),
                'renderedStageBody' => EmailSettingsService::renderText($stageBodyTemplate, $variables),
                'renderedCtaLabel' => EmailSettingsService::renderText($templates['cta_label'], $variables),
                'renderedClosing' => EmailSettingsService::renderText($templates['closing'], $variables),
                'renderedSignatureName' => EmailSettingsService::renderText($templates['signature_name'], $variables),
                'renderedFooterNote' => EmailSettingsService::renderText($templates['footer_note'], $variables),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
