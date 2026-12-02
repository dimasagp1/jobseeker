<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class CandidateProfileFormatter
{
    public const SKILL_LEVEL_LABELS = [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Mahir',
        'expert' => 'Ahli',
    ];

    /**
     * Format profil pelamar secara lengkap untuk ditampilkan pada halaman Admin
     * (Review Lamaran maupun Detail Profil Pelamar).
     *
     * @return array<string, mixed>
     */
    public static function format(?User $user): array
    {
        $profile = $user?->seekerProfile;

        $experiences = ($profile && $profile->relationLoaded('experiences'))
            ? $profile->experiences
                ->sortByDesc(fn ($exp) => $exp->start_date?->timestamp ?? 0)
                ->map(fn ($exp) => [
                    'id' => $exp->id,
                    'job_title' => $exp->job_title,
                    'company_name' => $exp->company_name,
                    'location' => $exp->location,
                    'period' => trim(
                        ($exp->start_date?->translatedFormat('M Y') ?? '-')
                        . ' – '
                        . ($exp->end_date ? $exp->end_date->translatedFormat('M Y') : 'Sekarang')
                    ),
                    'description' => $exp->description,
                ])
                ->values()
                ->all()
            : [];

        $educations = ($profile && $profile->relationLoaded('educations'))
            ? $profile->educations
                ->sortByDesc(fn ($edu) => $edu->start_date?->timestamp ?? 0)
                ->map(fn ($edu) => [
                    'id' => $edu->id,
                    'institution' => $edu->institution,
                    'degree' => $edu->degree,
                    'field_of_study' => $edu->field_of_study,
                    'period' => trim(
                        ($edu->start_date?->format('Y') ?? '-')
                        . ' – '
                        . ($edu->end_date ? $edu->end_date->format('Y') : 'Sekarang')
                    ),
                ])
                ->values()
                ->all()
            : [];

        $skills = ($profile && $profile->relationLoaded('skills'))
            ? $profile->getRelation('skills')
                ->map(function ($skill) {
                    $rawLevel = strtolower(trim((string) ($skill->proficiency_level ?? '')));
                    $levelLabel = self::SKILL_LEVEL_LABELS[$rawLevel]
                        ?? ($skill->proficiency_level ?: null);

                    return [
                        'id' => $skill->id,
                        'skill_name' => $skill->skill_name ?? $skill->name,
                        'proficiency_level' => $levelLabel,
                    ];
                })
                ->values()
                ->all()
            : [];

        $birthDate = $profile?->birth_date ? Carbon::parse($profile->birth_date) : null;
        $age = $birthDate ? $birthDate->age : null;

        $genderLabel = match ($profile?->gender) {
            'male' => 'Laki-laki',
            'female' => 'Perempuan',
            'other' => 'Lainnya',
            default => '-',
        };

        $expectedSalary = ($profile && $profile->expected_salary !== null && $profile->expected_salary !== '')
            ? (float) $profile->expected_salary
            : null;

        $latestDegree = $educations[0]['degree'] ?? null;
        $educationLevel = $profile?->education_level ?: ($latestDegree ?: '-');

        $phone = $profile?->phone ? trim((string) $profile->phone) : '';
        $whatsappUrl = self::buildWhatsappUrl($phone);

        $languages = is_array($profile?->languages)
            ? array_values(array_filter(array_map(fn ($l) => trim((string) $l), $profile->languages)))
            : [];

        $resumePath = $profile?->resume_path ?: null;

        $points = 0;
        if ($user?->avatar) $points++;
        if ($profile?->summary) $points++;
        if ($profile?->phone && ($profile?->address || $profile?->home_location_details)) $points++;
        if (count($experiences) > 0 || count($educations) > 0) $points++;
        if ($resumePath) $points++;
        $completeness = (int) round(($points / 5) * 100);

        return [
            'id' => $user?->id,
            'name' => $user?->name ?? 'Kandidat',
            'email' => $user?->email ?? '-',
            'avatar_url' => $user?->avatar ? asset('storage/' . $user->avatar) : null,
            'has_profile' => (bool) $profile,
            'completeness' => $completeness,
            'phone' => $phone !== '' ? $phone : '-',
            'whatsapp_url' => $whatsappUrl,
            'city' => $profile?->home_location_details ?: ($profile?->city ?: '-'),
            'address' => $profile?->address ? trim((string) $profile->address) : null,
            'birth_date_formatted' => $birthDate ? $birthDate->translatedFormat('d M Y') : '-',
            'age' => $age,
            'gender_label' => $genderLabel,
            'education_level' => $educationLevel,
            'expected_salary' => $expectedSalary,
            'expected_salary_formatted' => $expectedSalary !== null
                ? 'Rp ' . number_format($expectedSalary, 0, ',', '.')
                : '-',
            'linkedin_url' => $profile?->linkedin_url ?: null,
            'portfolio_url' => $profile?->portfolio_url ?: null,
            'languages' => $languages,
            'summary' => $profile?->summary ?: ($profile?->bio ?: null),
            'resume_url' => $resumePath ? asset('storage/' . $resumePath) : null,
            'resume_filename' => $profile?->resume_filename ?: ($resumePath ? basename($resumePath) : null),
            'resume_is_pdf' => $resumePath ? str_ends_with(strtolower($resumePath), '.pdf') : false,
            'experiences' => $experiences,
            'educations' => $educations,
            'skills' => $skills,
        ];
    }

    protected static function buildWhatsappUrl(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }
}

