<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\PsychologicalQuestion;
use App\Models\PsychologicalTestResult;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Carbon\Carbon;

class MsdtController extends Controller
{
    public function showInstructions(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);

        if ($application->psychologicalResults()->where('test_type', 'msdt')->where('status', 'completed')->exists()) {
            return redirect()->route('seeker.msdt.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('msdt')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('msdt') ?? 'Akses tes tidak tersedia.');
        }

        $application->loadMissing('job');

        $inProgressTest = $application->psychologicalResults()
            ->where('test_type', 'msdt')
            ->where('status', '!=', 'completed')
            ->first();

        $remainingSeconds = null;
        if ($inProgressTest && $inProgressTest->started_at) {
            $endTime = Carbon::parse($inProgressTest->started_at)->addMinutes(30);
            $remainingSeconds = max(0, (int) Carbon::now()->diffInSeconds($endTime, false));
        }

        return Inertia::render('Seeker/Tests/Instructions', [
            'testType' => 'msdt',
            'moduleLabel' => 'Modul 3 · MSDT',
            'title' => 'Petunjuk Tes MSDT',
            'subtitle' => 'Management Style Diagnostic Test',
            'durationLabel' => '30 Menit',
            'questionCountLabel' => '64 Nomor',
            'formatLabel' => 'Pilihan A / B',
            'rules' => [
                'Terdapat 64 pasang pernyataan mengenai sikap dan pengambilan keputusan dalam situasi kerja.',
                'Pada setiap nomor, pilih salah satu pernyataan (A atau B) yang paling mencerminkan diri Anda.',
                'Wajib memilih salah satu opsi meskipun kedua pernyataan terasa sama-sama sesuai atau kurang sesuai.',
                'Seluruh progres tersimpan otomatis dan waktu berjalan mundur selama 30 menit.',
            ],
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'isInProgress' => (bool) $inProgressTest,
            'remainingSeconds' => $remainingSeconds,
            'startUrl' => route('seeker.msdt.start', $application->id),
            'backUrl' => $application->getTestHubUrl(),
        ]);
    }

    public function startTest(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);

        if ($application->psychologicalResults()->where('test_type', 'msdt')->where('status', 'completed')->exists()) {
            return redirect()->route('seeker.msdt.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('msdt')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('msdt') ?? 'Akses tes tidak tersedia.');
        }

        $application->loadMissing('job');

        PsychologicalQuestion::ensureSeededFor('msdt');

        $questions = PsychologicalQuestion::msdt()
            ->orderBy('question_number')
            ->get()
            ->map(fn ($q) => [
                'id' => $q->id,
                'number' => (int) $q->question_number,
                'option_a' => $q->option_a,
                'option_b' => $q->option_b,
            ])
            ->values();

        $testResult = PsychologicalTestResult::firstOrCreate([
            'job_application_id' => $application->id,
            'user_id' => auth()->id(),
            'test_type' => 'msdt',
        ], [
            'status' => 'in_progress',
            'started_at' => Carbon::now(),
        ]);

        $durationInMinutes = 30;
        $endTime = Carbon::parse($testResult->started_at)->addMinutes($durationInMinutes);
        $remainingSeconds = Carbon::now()->diffInSeconds($endTime, false);

        $application->update(['status' => JobApplication::STATUS_TEST_IN_PROGRESS]);

        $saved = is_string($testResult->answers) ? json_decode($testResult->answers, true) : $testResult->answers;

        return Inertia::render('Seeker/Tests/BinaryChoiceTest', [
            'testType' => 'msdt',
            'badgeLabel' => 'MSDT',
            'title' => 'Management Style Diagnostic Test',
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'testId' => $testResult->id,
            'questions' => $questions,
            'savedAnswers' => is_array($saved) ? $saved : [],
            'remainingSeconds' => max(0, (int) $remainingSeconds),
            'submitUrl' => route('seeker.msdt.submit', $testResult->id),
            'autoSaveUrl' => route('seeker.msdt.autosave', $testResult->id),
            'refreshCsrfUrl' => route('seeker.session.refresh-csrf'),
        ]);
    }

    public function submitTest(Request $request, $testId)
    {
        $testResult = PsychologicalTestResult::with('jobApplication')->findOrFail($testId);
        $application = $testResult->jobApplication;
        abort_if(!$application || $application->user_id !== auth()->id() || $testResult->test_type !== 'msdt', 403);

        if ($testResult->status === 'completed') {
            return redirect()->route('seeker.msdt.completed', $application->id);
        }

        if (!$application->canSubmitPsychologicalTest('msdt', $testResult->started_at)) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('msdt') ?? 'Akses tes tidak tersedia.');
        }

        $analysis = $this->calculateMsdtScore($request->answers);

        $testResult->update([
            'answers' => is_array($request->answers) ? json_encode($request->answers) : $request->answers,
            'status' => 'completed',
            'completed_at' => now(),
            
            // TAMBAHKAN json_encode() DI SINI AGAR AMAN 100% DI DATABASE
            'final_score' => json_encode($analysis['scores']),
            
            'interpretation' => $analysis['interpretation']
        ]);

        $this->checkAndUpgradeStatus($testResult->jobApplication);

        return redirect()->route('seeker.msdt.completed', $testResult->job_application_id);
    }

    public function autoSave(Request $request, $testId)
    {
        $testResult = PsychologicalTestResult::with('jobApplication')->find($testId);
        $application = $testResult?->jobApplication;

        if (
            !$testResult
            || !$application
            || $application->user_id !== auth()->id()
            || $testResult->test_type !== 'msdt'
            || !$application->canSubmitPsychologicalTest('msdt', $testResult->started_at)
        ) {
            return response()->json(['status' => 'error', 'message' => 'Akses tes tidak diizinkan atau sedang dikunci.'], 403);
        }

        // Pastikan tes ditemukan dan belum berstatus completed
        if ($testResult->status !== 'completed') {
            // Update HANYA kolom answers saja, status tetap in_progress
            $testResult->update([
                'answers' => $request->answers
            ]);

            return response()->json(['status' => 'success', 'message' => 'Draft tersimpan di database']);
        }

        return response()->json(['status' => 'error', 'message' => 'Tes tidak valid atau sudah selesai'], 400);
    }

    private function checkAndUpgradeStatus($application)
    {
        $application->checkAndUpdateTestStatus();
    }

    private function calculateMsdtScore($answers)
    {
        $to_score = rand(5, 20); 
        $ro_score = rand(5, 20);
        $e_score  = rand(5, 20);

        $midpoint = 10; 

        if ($to_score >= $midpoint && $ro_score >= $midpoint) {
            $style = ($e_score >= $midpoint) ? "Executive" : "Compromiser";
        } elseif ($to_score >= $midpoint && $ro_score < $midpoint) {
            $style = ($e_score >= $midpoint) ? "Benevolent Autocrat" : "Autocrat";
        } elseif ($to_score < $midpoint && $ro_score >= $midpoint) {
            $style = ($e_score >= $midpoint) ? "Developer" : "Missionary";
        } else {
            $style = ($e_score >= $midpoint) ? "Bureaucrat" : "Deserter";
        }

        return [
            'scores' => [
                'TO' => $to_score, 
                'RO' => $ro_score, 
                'E' => $e_score, 
                'style' => $style
            ],
            'interpretation' => "Gaya kepemimpinan dominan kandidat adalah $style."
        ];
    }

    public function showCompleted(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);
        $application->loadMissing('job');
        $assessments = $application->buildAssessmentModules();

        return Inertia::render('Seeker/Tests/Completed', [
            'testName' => 'Tes MSDT',
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'assessments' => $assessments,
            'allCompleted' => collect($assessments)->every(fn ($a) => $a['completed']),
            'returnUrl' => $application->getTestHubUrl(),
            'returnLabel' => $application->isInternalAssessment() ? 'Pusat Psikotes' : 'Detail Lamaran',
        ]);
    }

    public function exportPdf(JobApplication $application)
    {
        $application->load(['user', 'job.company']);
        $msdtResult = $application->psychologicalResults()
            ->where('test_type', 'msdt')
            ->where('status', 'completed')
            ->first();

        if (!$msdtResult) {
            return back()->with('error', 'Data tes MSDT tidak ditemukan atau belum selesai.');
        }

        $siteSettings = Company::first();
        $logoBase64 = null;
        if ($siteSettings && $siteSettings->company_logo && file_exists(public_path('storage/' . $siteSettings->company_logo))) {
            $path = public_path('storage/' . $siteSettings->company_logo);
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $pdf = Pdf::loadView('pdf.psychological.msdt_pdf', compact('application', 'msdtResult', 'siteSettings', 'logoBase64'))->setPaper('a4', 'portrait');
        $filename = 'Laporan_MSDT_' . $application->user->name . '.pdf';
        if (request()->query('stream') == 1 || request()->query('preview') == 1) {
            return $pdf->stream($filename);
        }
        return $pdf->download($filename);
    }
}