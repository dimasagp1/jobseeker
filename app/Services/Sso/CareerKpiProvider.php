<?php

namespace App\Services\Sso;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Herbatech\SsoBridge\Contracts\SsoKpiProviderInterface;
use Throwable;

class CareerKpiProvider implements SsoKpiProviderInterface
{
    public function getMetrics(array $context = []): array
    {
        $user = $this->resolveUser($context);
        $role = strtolower(trim((string) ($context['local_role'] ?? ($user?->role ?? ($context['global_level'] ?? 'seeker')))));

        try {
            if (in_array($role, ['superadmin', 'admin', 'direktur', 'director', 'general_manager', 'gm', 'manager', 'spv'], true)) {
                $activeJobs = Job::query()
                    ->where('status', 'published')
                    ->where(function ($q): void {
                        $q->whereNull('deadline')->orWhereDate('deadline', '>=', now()->toDateString());
                    })
                    ->count();

                $pendingReview = JobApplication::query()
                    ->where(function ($q): void {
                        $q->whereNull('application_type')->orWhere('application_type', 'recruitment');
                    })
                    ->where('status', 'pending')
                    ->count();

                $inAssessment = JobApplication::query()
                    ->whereIn('status', ['test_invited', 'test_in_progress', 'test_completed', 'interview'])
                    ->count();

                $acceptedThisMonth = JobApplication::query()
                    ->where('status', 'accepted')
                    ->whereYear('updated_at', now()->year)
                    ->whereMonth('updated_at', now()->month)
                    ->count();

                return [
                    'headline' => 'Pipeline Rekrutmen & Psikotes',
                    'metrics' => [
                        ['label' => 'Lowongan Aktif', 'value' => $activeJobs],
                        ['label' => 'Pelamar Baru (Pending)', 'value' => $pendingReview],
                        ['label' => 'Psikotes & Interview', 'value' => $inAssessment],
                        ['label' => 'Diterima Bulan Ini', 'value' => $acceptedThisMonth],
                    ],
                ];
            }

            // Seeker / Individual internal assessment
            $myApps = $user
                ? JobApplication::query()->where('user_id', $user->id)->count()
                : 0;

            $myPendingTests = $user
                ? JobApplication::query()
                    ->where('user_id', $user->id)
                    ->whereIn('status', ['test_invited', 'test_in_progress'])
                    ->where('test_access_enabled', true)
                    ->count()
                : 0;

            return [
                'headline' => 'Portal Kandidat & Asesmen',
                'metrics' => [
                    ['label' => 'Lamaran / Asesmen Saya', 'value' => $myApps],
                    ['label' => 'Tes Aktif Tersedia', 'value' => $myPendingTests],
                ],
            ];
        } catch (Throwable) {
            return [
                'headline' => 'Career & Recruitment Terhubung',
                'metrics' => [],
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function resolveUser(array $context): ?User
    {
        foreach (array_filter([$context['target_email'] ?? null, $context['email'] ?? null]) as $email) {
            $found = User::query()->where('email', $email)->first();
            if ($found) {
                return $found;
            }
        }

        return null;
    }
}
