<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestConnectionMail extends Mailable
{
    use Queueable, SerializesModels;

    public ?Company $site;
    public string $senderEmail;
    public string $mailerUsed;

    public function __construct(?Company $site, string $senderEmail, string $mailerUsed)
    {
        $this->site = $site;
        $this->senderEmail = $senderEmail;
        $this->mailerUsed = $mailerUsed;
    }

    public function envelope(): Envelope
    {
        $companyName = $this->site?->company_name ?? config('app.name', 'Portal Rekrutmen');
        $replyTo = [];
        $replyToAddress = trim((string) ($this->site?->mail_reply_to_address ?? ''));
        if ($replyToAddress !== '') {
            $replyTo[] = new Address($replyToAddress, $this->site?->mail_from_name ?: $companyName);
        }

        return new Envelope(
            replyTo: $replyTo,
            subject: "Uji Koneksi Email Berhasil — {$companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.test_connection',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
