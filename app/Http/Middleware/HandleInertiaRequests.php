<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'inertia';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $siteSettings = null;
        try {
            $siteSettings = Cache::remember('global_site_settings', 1440, function () {
                return Company::first();
            });
        } catch (\Throwable $e) {
            $siteSettings = null;
        }

        $hasAssessmentMenu = false;
        $activeAssessmentsCount = 0;

        if ($user && $user->isSeeker()) {
            try {
                $assessmentQuery = $user->applications()
                    ->whereIn('status', [
                        JobApplication::STATUS_TEST_INVITED,
                        JobApplication::STATUS_TEST_IN_PROGRESS,
                        JobApplication::STATUS_TEST_COMPLETED,
                    ]);

                if (Schema::hasColumn('job_applications', 'test_access_enabled')) {
                    $assessmentQuery->where('test_access_enabled', true)
                        ->where(function ($q) {
                            $q->where('status', JobApplication::STATUS_TEST_COMPLETED);

                            if (Schema::hasColumn('job_applications', 'test_expires_at')) {
                                $q->orWhere(function ($open) {
                                    $open->whereIn('status', [
                                        JobApplication::STATUS_TEST_INVITED,
                                        JobApplication::STATUS_TEST_IN_PROGRESS,
                                    ])->where(fn ($exp) => $exp->whereNull('test_expires_at')->orWhere('test_expires_at', '>=', now()));
                                });
                            } else {
                                $q->orWhereIn('status', [
                                    JobApplication::STATUS_TEST_INVITED,
                                    JobApplication::STATUS_TEST_IN_PROGRESS,
                                ]);
                            }
                        });
                }

                $hasAssessmentMenu = (clone $assessmentQuery)->exists();

                $openQuery = $user->applications()
                    ->whereIn('status', [
                        JobApplication::STATUS_TEST_INVITED,
                        JobApplication::STATUS_TEST_IN_PROGRESS,
                    ]);
                if (Schema::hasColumn('job_applications', 'test_access_enabled')) {
                    $openQuery->where('test_access_enabled', true);
                }
                if (Schema::hasColumn('job_applications', 'test_expires_at')) {
                    $openQuery->where(fn ($q) => $q->whereNull('test_expires_at')->orWhere('test_expires_at', '>=', now()));
                }
                $activeAssessmentsCount = $openQuery->count();
            } catch (\Throwable $e) {
                $hasAssessmentMenu = false;
                $activeAssessmentsCount = 0;
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'avatar_url' => $user->avatar ? asset('storage/' . $user->avatar) : null,
                    'is_superadmin' => $user->isSuperAdmin(),
                    'is_admin' => $user->isAdmin(),
                    'is_staff' => $user->isStaff(),
                    'is_seeker' => $user->isSeeker(),
                    'has_assessment_menu' => $hasAssessmentMenu,
                    'active_assessments_count' => $activeAssessmentsCount,
                ] : null,
            ],
            'siteSettings' => $siteSettings ? [
                'company_name' => $siteSettings->company_name ?? config('app.name', 'HerbaTech Job Portal'),
                'company_description' => $siteSettings->company_description,
                'company_logo_url' => $siteSettings->company_logo ? asset('storage/' . $siteSettings->company_logo) : null,
                'favicon_url' => $siteSettings->favicon ? asset('storage/' . $siteSettings->favicon) : null,
                'hero_title' => $siteSettings->hero_title,
                'hero_description' => $siteSettings->hero_description,
                'hero_image_url' => $siteSettings->hero_image ? asset('storage/' . $siteSettings->hero_image) : null,
                'hero_cta_text' => $siteSettings->hero_cta_text,
                'guest_banner_title' => $siteSettings->guest_banner_title,
                'guest_banner_description' => $siteSettings->guest_banner_description,
                'guest_banner_image_url' => $siteSettings->guest_banner_image ? asset('storage/' . $siteSettings->guest_banner_image) : null,
                'register_title' => $siteSettings->register_title,
                'register_description' => $siteSettings->register_description,
                'theme_palette' => $siteSettings->theme_palette ?? 'emerald',
                'default_theme_mode' => $siteSettings->default_theme_mode ?? 'light',
            ] : [
                'company_name' => config('app.name', 'HerbaTech Job Portal'),
                'theme_palette' => 'emerald',
                'default_theme_mode' => 'light',
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
