<?php

namespace App\Services;

use App\Models\JobApplicationReference;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ApplicationQuestionnaireFormatter
{
    public const TOTAL_QUESTIONS = 16;

    /**
     * Daftar definisi kuesioner pelamar sesuai urutan pada formulir lamaran.
     *
     * @return array<int, array{key: string, number: int, section: string, label: string, type: string}>
     */
    public static function definitions(): array
    {
        return [
            ['key' => 'q1', 'number' => 1, 'section' => 'readiness', 'label' => 'Data profil & dokumen benar?', 'type' => 'boolean'],
            ['key' => 'q2', 'number' => 2, 'section' => 'readiness', 'label' => 'Bersedia bekerja penuh waktu?', 'type' => 'boolean'],
            ['key' => 'q3', 'number' => 3, 'section' => 'readiness', 'label' => 'Bersedia relokasi mandiri jika luar kota?', 'type' => 'boolean'],
            ['key' => 'q4', 'number' => 4, 'section' => 'readiness', 'label' => 'Memiliki kendaraan pribadi?', 'type' => 'boolean'],
            ['key' => 'q5', 'number' => 5, 'section' => 'readiness', 'label' => 'Ekspektasi Gaji Bulanan', 'type' => 'currency'],
            ['key' => 'q6', 'number' => 6, 'section' => 'readiness', 'label' => 'Tingkat Keahlian Teknis (1–10)', 'type' => 'rating'],
            ['key' => 'q15', 'number' => 7, 'section' => 'readiness', 'label' => 'Tanggal tercepat bisa mulai bekerja', 'type' => 'date'],
            ['key' => 'q16', 'number' => 8, 'section' => 'readiness', 'label' => 'Alamat Domisili Saat Ini', 'type' => 'address'],

            ['key' => 'q7', 'number' => 9, 'section' => 'essay', 'label' => 'Pencapaian terbesar karier/pendidikan Anda', 'type' => 'essay'],
            ['key' => 'q8', 'number' => 10, 'section' => 'essay', 'label' => 'Satu keahlian spesifik paling relevan untuk posisi ini', 'type' => 'text'],
            ['key' => 'q9', 'number' => 11, 'section' => 'essay', 'label' => 'Preferensi gaya kerja', 'type' => 'badge'],
            ['key' => 'q10', 'number' => 12, 'section' => 'essay', 'label' => 'Budaya kerja yang memotivasi Anda', 'type' => 'text'],
            ['key' => 'q11', 'number' => 13, 'section' => 'essay', 'label' => 'Cara menyikapi kritik dari atasan', 'type' => 'essay'],
            ['key' => 'q12', 'number' => 14, 'section' => 'essay', 'label' => 'Pengalaman menghadapi perbedaan pendapat dalam tim', 'type' => 'essay'],
            ['key' => 'q13', 'number' => 15, 'section' => 'essay', 'label' => 'Mengapa tertarik melamar di perusahaan kami?', 'type' => 'essay'],
            ['key' => 'q14', 'number' => 16, 'section' => 'essay', 'label' => 'Target karier Anda dalam 1–3 tahun ke depan', 'type' => 'text'],
        ];
    }

    /**
     * Ringkasan ringan status pengisian kuesioner untuk tabel daftar lamaran.
     *
     * @param  mixed  $rawAnswers
     * @return array{has_answers: bool, answered: int, total: int, is_complete: bool}
     */
    public static function summarize(mixed $rawAnswers): array
    {
        $answers = self::normalizeAnswers($rawAnswers);
        $answered = 0;

        foreach (self::definitions() as $def) {
            if (self::isFilled($answers[$def['key']] ?? null)) {
                $answered++;
            }
        }

        return [
            'has_answers' => $answered > 0,
            'answered' => $answered,
            'total' => self::TOTAL_QUESTIONS,
            'is_complete' => $answered >= self::TOTAL_QUESTIONS,
        ];
    }

    /**
     * Format lengkap kuesioner untuk halaman detail lamaran (Admin & Pelamar).
     *
     * @param  mixed  $rawAnswers
     * @return array<string, mixed>
     */
    public static function format(mixed $rawAnswers): array
    {
        $answers = self::normalizeAnswers($rawAnswers);
        $summary = self::summarize($answers);

        $readiness = [];
        $essays = [];

        foreach (self::definitions() as $def) {
            $raw = $answers[$def['key']] ?? null;
            $filled = self::isFilled($raw);
            $display = $filled ? self::formatValue($raw, $def['type']) : null;

            $item = [
                'key' => $def['key'],
                'number' => $def['number'],
                'label' => $def['label'],
                'type' => $def['type'],
                'raw' => $filled ? (is_scalar($raw) ? (string) $raw : null) : null,
                'display' => $display,
                'filled' => $filled,
                'score' => $def['type'] === 'rating' && $filled && is_numeric($raw)
                    ? max(0, min(10, (int) $raw))
                    : null,
            ];

            if ($def['section'] === 'readiness') {
                $readiness[] = $item;
            } else {
                $essays[] = $item;
            }
        }

        return [
            'has_answers' => $summary['has_answers'],
            'answered' => $summary['answered'],
            'total' => $summary['total'],
            'is_complete' => $summary['is_complete'],
            'readiness' => $readiness,
            'essays' => $essays,
        ];
    }

    /**
     * Format konsisten untuk daftar referensi kerja pelamar.
     *
     * @param  Collection<int, JobApplicationReference>|iterable<JobApplicationReference>  $references
     * @return array<int, array<string, mixed>>
     */
    public static function formatReferences(iterable $references): array
    {
        $items = [];

        foreach ($references as $ref) {
            $typeName = $ref->referenceType?->name
                ?: ($ref->reference_type_name ?: 'Referensi');
            $fullName = $ref->full_name ?: ($ref->name ?? '-');
            $whatsapp = $ref->whatsapp_number ?: ($ref->phone ?? '');

            $items[] = [
                'id' => $ref->id,
                'type' => $typeName,
                'full_name' => $fullName,
                'relationship' => $ref->relationship ?: '-',
                'whatsapp_number' => $whatsapp !== '' ? $whatsapp : '-',
                'whatsapp_url' => $ref->whatsapp_url,
                'email' => $ref->email ?: '-',
            ];
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function normalizeAnswers(mixed $rawAnswers): array
    {
        if (is_array($rawAnswers)) {
            return $rawAnswers;
        }

        if (is_string($rawAnswers) && trim($rawAnswers) !== '') {
            $decoded = json_decode($rawAnswers, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    protected static function isFilled(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        if (is_string($value)) {
            return trim($value) !== '';
        }

        return is_numeric($value) || is_bool($value);
    }

    protected static function formatValue(mixed $raw, string $type): string
    {
        $stringValue = trim((string) $raw);

        return match ($type) {
            'currency' => is_numeric($stringValue)
                ? 'Rp ' . number_format((float) $stringValue, 0, ',', '.')
                : $stringValue,
            'rating' => is_numeric($stringValue)
                ? max(0, min(10, (int) $stringValue)) . ' / 10'
                : $stringValue,
            'date' => self::formatDate($stringValue),
            default => $stringValue,
        };
    }

    protected static function formatDate(string $value): string
    {
        try {
            return Carbon::parse($value)->translatedFormat('d M Y');
        } catch (\Throwable) {
            return $value;
        }
    }
}

