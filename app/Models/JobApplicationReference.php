<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobApplicationReference extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_application_id',
        'reference_type_id',
        'reference_type_name',
        'full_name',
        'relationship',
        'whatsapp_number',
        'email',
    ];

    public function application()
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function referenceType()
    {
        return $this->belongsTo(ReferenceType::class);
    }

    /**
     * Membersihkan input nomor WhatsApp dari spasi, tanda hubung, dan tanda kurung.
     */
    public static function normalizeWhatsappInput(?string $value): string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        $hasPlusPrefix = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        return ($hasPlusPrefix ? '+' : '') . $digits;
    }

    /**
     * Mengembalikan URL tautan WhatsApp (wa.me) untuk memudahkan HR menghubungi referensi.
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }
}

