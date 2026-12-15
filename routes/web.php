<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Psychological\KraepelinController;
use App\Http\Controllers\Psychological\PsychologicalPdfController;
use App\Http\Controllers\Seeker\DashboardController as SeekerDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicJobController;

// Auth Routes (Breeze / Inertia Vue)
require __DIR__ . '/auth.php';

// ------------------------------------------------------------------
// Public Routes
// ------------------------------------------------------------------
Route::get('/', [PublicJobController::class, 'home'])->name('home');

Route::controller(PublicJobController::class)->group(function () {
    Route::get('/jobs', 'index')->name('public.jobs.index');
    Route::get('/job/{job}', 'show')->name('public.jobs.show');
});

// ------------------------------------------------------------------
// Dashboard Redirect & Shared Auth Routes
// ------------------------------------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isSeeker()) {
            return redirect()->route('seeker.dashboard');
        }
        return redirect('/');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ------------------------------------------------------------------
// Admin & Superadmin Routes (Operasional Rekrutmen + Lokasi & Referensi)
// ------------------------------------------------------------------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'role:superadmin,admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/statistics', [AdminDashboardController::class, 'statistics'])->name('statistics');

    // Global Theme & Color Palette Sync (Admin HR & Superadmin)
    Route::post('/theme', [ThemeController::class, 'updateGlobal'])->name('theme.update');

    // Job Management
    Route::resource('jobs', \App\Http\Controllers\Admin\JobController::class);
    Route::post('jobs/{job}/approve', [\App\Http\Controllers\Admin\JobController::class, 'approve'])->name('jobs.approve');
    Route::post('jobs/{job}/reject', [\App\Http\Controllers\Admin\JobController::class, 'reject'])->name('jobs.reject');

    // Master Data yang dapat diakses Admin HR & Superadmin
    Route::resource('locations', \App\Http\Controllers\Admin\LocationController::class);
    Route::resource('reference-types', \App\Http\Controllers\Admin\ReferenceTypeController::class)->except(['show']);

    // Application Management & Screening
    Route::resource('applications', \App\Http\Controllers\Admin\ApplicationController::class);
    Route::post('applications/{application}/status', [\App\Http\Controllers\Admin\ApplicationController::class, 'updateStatus'])->name('applications.update-status');
    Route::get('applications/{application}/download-cv', [\App\Http\Controllers\Admin\ApplicationController::class, 'downloadCv'])->name('applications.download-cv');
    Route::get('applications/{application}/download-cover-letter', [\App\Http\Controllers\Admin\ApplicationController::class, 'downloadCoverLetter'])->name('applications.download-cover-letter');

    // Psikotes Karyawan Internal (Akses Admin HR & Superadmin)
    Route::prefix('assessments')->name('assessments.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\EmployeeAssessmentController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\EmployeeAssessmentController::class, 'store'])->name('store');
        Route::put('/{application}', [\App\Http\Controllers\Admin\EmployeeAssessmentController::class, 'update'])->name('update');
        Route::post('/{application}/toggle-access', [\App\Http\Controllers\Admin\EmployeeAssessmentController::class, 'toggleAccess'])->name('toggle-access');
        Route::post('/{application}/reset-tests', [\App\Http\Controllers\Admin\EmployeeAssessmentController::class, 'resetTests'])->name('reset-tests');
        Route::delete('/{application}', [\App\Http\Controllers\Admin\EmployeeAssessmentController::class, 'destroy'])->name('destroy');
    });

    // Export PDF Hasil Psikotes (DomPDF Blade)
    Route::get('applications/{application}/kraepelin-pdf', [KraepelinController::class, 'exportPdf'])->name('applications.kraepelin-pdf');
    Route::get('applications/{application}/msdt-pdf', [\App\Http\Controllers\Seeker\MsdtController::class, 'exportPdf'])->name('applications.msdt-pdf');
    Route::get('applications/{application}/papi-pdf', [\App\Http\Controllers\Seeker\PapiController::class, 'exportPdf'])->name('applications.papi-pdf');
    Route::get('applications/{application}/disc-pdf', [\App\Http\Controllers\Seeker\DiscController::class, 'exportPdf'])->name('applications.disc-pdf');
    Route::get('applications/{application}/all-psychological-pdf', [PsychologicalPdfController::class, 'downloadAll'])->name('applications.all-psychological-pdf');
    Route::get('kraepelin/{application}', [KraepelinController::class, 'exportPdf'])->name('kraepelin.show');

    // Reports Operasional Rekrutmen
    Route::get('reports/jobs', [\App\Http\Controllers\Admin\ReportController::class, 'jobs'])->name('reports.jobs');
    Route::get('reports/applications', [\App\Http\Controllers\Admin\ReportController::class, 'applications'])->name('reports.applications');

    // ------------------------------------------------------------------
    // Superadmin Exclusive Routes (Kontrol Penuh Data Master & Sistem)
    // ------------------------------------------------------------------
    Route::middleware(['role:superadmin'])->group(function () {
        // User Management (Seeker, Admin HR, Superadmin)
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        Route::post('users/{user}/toggle-status', [\App\Http\Controllers\Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Master Kategori Pekerjaan
        Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class);

        // Identitas, Branding & Pengaturan Portal
        Route::get('settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');

        // Pengaturan Email Pengirim (SMTP / Google App Password) & Template Pesan
        Route::get('email-settings', [\App\Http\Controllers\Admin\EmailSettingController::class, 'index'])->name('email-settings.index');
        Route::post('email-settings', [\App\Http\Controllers\Admin\EmailSettingController::class, 'update'])->name('email-settings.update');
        Route::post('email-settings/test', [\App\Http\Controllers\Admin\EmailSettingController::class, 'sendTest'])->name('email-settings.test');

        // Laporan Pengguna Sistem
        Route::get('reports/users', [\App\Http\Controllers\Admin\ReportController::class, 'users'])->name('reports.users');
    });
});

// ------------------------------------------------------------------
// Seeker Routes (Role: Seeker)
// ------------------------------------------------------------------
Route::prefix('seeker')->name('seeker.')->middleware(['auth', 'verified', 'role:seeker'])->group(function () {
    Route::get('/dashboard', [SeekerDashboardController::class, 'index'])->name('dashboard');

    // Profile Management
    Route::get('/profile', [\App\Http\Controllers\Seeker\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [\App\Http\Controllers\Seeker\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/education', [\App\Http\Controllers\Seeker\ProfileController::class, 'storeEducation'])->name('profile.education.store');
    Route::delete('/profile/education/{education}', [\App\Http\Controllers\Seeker\ProfileController::class, 'destroyEducation'])->name('profile.education.destroy');
    Route::post('/profile/experience', [\App\Http\Controllers\Seeker\ProfileController::class, 'storeExperience'])->name('profile.experience.store');
    Route::delete('/profile/experience/{experience}', [\App\Http\Controllers\Seeker\ProfileController::class, 'destroyExperience'])->name('profile.experience.destroy');
    Route::post('/profile/skill', [\App\Http\Controllers\Seeker\ProfileController::class, 'storeSkill'])->name('profile.skill.store');
    Route::delete('/profile/skill/{skill}', [\App\Http\Controllers\Seeker\ProfileController::class, 'destroySkill'])->name('profile.skill.destroy');
    Route::post('/profile/certificate', [\App\Http\Controllers\Seeker\ProfileController::class, 'storeCertificate'])->name('profile.certificate.store');
    Route::delete('/profile/certificate/{certificate}', [\App\Http\Controllers\Seeker\ProfileController::class, 'destroyCertificate'])->name('profile.certificate.destroy');

    // Jobs & Applications (Khusus Pelamar Eksternal, disembunyikan untuk Karyawan Internal)
    Route::middleware(['external.seeker'])->group(function () {
        Route::get('/jobs', [\App\Http\Controllers\Seeker\JobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{job}', [\App\Http\Controllers\Seeker\JobController::class, 'show'])->name('jobs.show');
        Route::post('/jobs/{job}/save', [\App\Http\Controllers\Seeker\JobController::class, 'save'])->name('jobs.save');
        Route::delete('/jobs/{job}/unsave', [\App\Http\Controllers\Seeker\JobController::class, 'unsave'])->name('jobs.unsave');
        Route::get('/jobs/{job}/apply', [\App\Http\Controllers\Seeker\JobController::class, 'showApplyForm'])->name('jobs.apply.form');
        Route::post('/jobs/{job}/submit', [\App\Http\Controllers\Seeker\JobController::class, 'submitApplication'])->name('jobs.apply.submit');
        Route::get('/applications', [\App\Http\Controllers\Seeker\ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [\App\Http\Controllers\Seeker\ApplicationController::class, 'show'])->name('applications.show');
        Route::delete('/applications/{application}', [\App\Http\Controllers\Seeker\ApplicationController::class, 'destroy'])->name('applications.destroy');
        Route::get('/saved-jobs', [\App\Http\Controllers\Seeker\SavedJobController::class, 'index'])->name('saved-jobs.index');
    });

    Route::get('/assessments', [\App\Http\Controllers\Seeker\AssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/session/refresh-csrf', function () {
        return response()->json([
            'status' => 'ok',
            'csrf_token' => csrf_token(),
        ]);
    })->name('session.refresh-csrf');

    // ---------------- TES PSIKOLOGI ----------------
    Route::prefix('kraepelin-test')->name('kraepelin.')->group(function () {
        Route::get('/{application}/instructions', [KraepelinController::class, 'showInstructions'])->name('instructions');
        Route::get('/{application}/start', [KraepelinController::class, 'startTest'])->name('start');
        Route::post('/{testId}/autosave', [KraepelinController::class, 'autoSave'])->name('autosave');
        Route::post('/{testId}/submit', [KraepelinController::class, 'submitTest'])->name('submit');
        Route::get('/{application}/completed', [KraepelinController::class, 'showCompleted'])->name('completed');
    });

    Route::prefix('msdt-test')->name('msdt.')->group(function () {
        Route::get('/{application}/instructions', [\App\Http\Controllers\Seeker\MsdtController::class, 'showInstructions'])->name('instructions');
        Route::get('/{application}/start', [\App\Http\Controllers\Seeker\MsdtController::class, 'startTest'])->name('start');
        Route::post('/{testId}/submit', [\App\Http\Controllers\Seeker\MsdtController::class, 'submitTest'])->name('submit');
        Route::post('/{testId}/autosave', [\App\Http\Controllers\Seeker\MsdtController::class, 'autoSave'])->name('autosave');
        Route::get('/{application}/completed', [\App\Http\Controllers\Seeker\MsdtController::class, 'showCompleted'])->name('completed');
    });

    Route::prefix('papi-test')->name('papi.')->group(function () {
        Route::get('/{application}/instructions', [\App\Http\Controllers\Seeker\PapiController::class, 'showInstructions'])->name('instructions');
        Route::get('/{application}/start', [\App\Http\Controllers\Seeker\PapiController::class, 'startTest'])->name('start');
        Route::post('/{testId}/submit', [\App\Http\Controllers\Seeker\PapiController::class, 'submitTest'])->name('submit');
        Route::post('/{testId}/autosave', [\App\Http\Controllers\Seeker\PapiController::class, 'autoSave'])->name('autosave');
        Route::get('/{application}/completed', [\App\Http\Controllers\Seeker\PapiController::class, 'showCompleted'])->name('completed');
    });

    Route::prefix('disc-test')->name('disc.')->group(function () {
        Route::get('/{application}/instructions', [\App\Http\Controllers\Seeker\DiscController::class, 'showInstructions'])->name('instructions');
        Route::get('/{application}/start', [\App\Http\Controllers\Seeker\DiscController::class, 'startTest'])->name('start');
        Route::post('/{testId}/submit', [\App\Http\Controllers\Seeker\DiscController::class, 'submitTest'])->name('submit');
        Route::post('/{testId}/autosave', [\App\Http\Controllers\Seeker\DiscController::class, 'autoSave'])->name('autosave');
        Route::get('/{application}/completed', [\App\Http\Controllers\Seeker\DiscController::class, 'showCompleted'])->name('completed');
    });
});
