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

class PapiController extends Controller
{
    public function showInstructions(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);

        if ($application->psychologicalResults()->where('test_type', 'papi')->where('status', 'completed')->exists()) {
            return redirect()->route('seeker.papi.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('papi')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('papi') ?? 'Akses tes tidak tersedia.');
        }

        $application->loadMissing('job');

        $inProgressTest = $application->psychologicalResults()
            ->where('test_type', 'papi')
            ->where('status', '!=', 'completed')
            ->first();

        $remainingSeconds = null;
        if ($inProgressTest && $inProgressTest->started_at) {
            $endTime = Carbon::parse($inProgressTest->started_at)->addMinutes(30);
            $remainingSeconds = max(0, (int) Carbon::now()->diffInSeconds($endTime, false));
        }

        return Inertia::render('Seeker/Tests/Instructions', [
            'testType' => 'papi',
            'moduleLabel' => 'Modul 4 · PAPI Kostick',
            'title' => 'Petunjuk Tes PAPI Kostick',
            'subtitle' => 'Perception and Preference Inventory',
            'durationLabel' => '30 Menit',
            'questionCountLabel' => '90 Nomor',
            'formatLabel' => 'Pilihan A / B',
            'rules' => [
                'Terdapat 90 pasang pernyataan mengenai preferensi peran dan kebutuhan kerja Anda.',
                'Pilih salah satu pernyataan (A atau B) yang paling menggambarkan kebiasaan kerja Anda.',
                'Wajib mengisi seluruh 90 nomor—jangan biarkan ada nomor yang kosong.',
                'Jawab secara jujur dan konsisten sesuai kondisi kerja Anda yang sebenarnya.',
            ],
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'isInProgress' => (bool) $inProgressTest,
            'remainingSeconds' => $remainingSeconds,
            'startUrl' => route('seeker.papi.start', $application->id),
            'backUrl' => $application->getTestHubUrl(),
        ]);
    }

    public function startTest(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);

        if ($application->psychologicalResults()->where('test_type', 'papi')->where('status', 'completed')->exists()) {
            return redirect()->route('seeker.papi.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('papi')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('papi') ?? 'Akses tes tidak tersedia.');
        }

        $application->loadMissing('job');

        PsychologicalQuestion::ensureSeededFor('papi');

        $questions = PsychologicalQuestion::papi()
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
            'test_type' => 'papi',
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
            'testType' => 'papi',
            'badgeLabel' => 'PAPI KOSTICK',
            'title' => 'Inventori Kepribadian PAPI Kostick',
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'testId' => $testResult->id,
            'questions' => $questions,
            'savedAnswers' => is_array($saved) ? $saved : [],
            'remainingSeconds' => max(0, (int) $remainingSeconds),
            'submitUrl' => route('seeker.papi.submit', $testResult->id),
            'autoSaveUrl' => route('seeker.papi.autosave', $testResult->id),
            'refreshCsrfUrl' => route('seeker.session.refresh-csrf'),
        ]);
    }

    public function submitTest(Request $request, $testId)
    {
        $testResult = PsychologicalTestResult::with('jobApplication')->findOrFail($testId);
        $application = $testResult->jobApplication;
        abort_if(!$application || $application->user_id !== auth()->id() || $testResult->test_type !== 'papi', 403);

        if ($testResult->status === 'completed') {
            return redirect()->route('seeker.papi.completed', $application->id);
        }

        if (!$application->canSubmitPsychologicalTest('papi', $testResult->started_at)) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('papi') ?? 'Akses tes tidak tersedia.');
        }

        $scores = $this->calculatePapiScore($request->answers);

        $testResult->update([
            // PERBAIKAN: Pastikan array answers di-encode ke JSON
            'answers' => is_array($request->answers) ? json_encode($request->answers) : $request->answers,
            'status' => 'completed',
            'completed_at' => now(),
            
            // PERBAIKAN: Pastikan scores di-encode ke JSON (meskipun model casts array, untuk berjaga-jaga)
            'final_score' => is_array($scores) ? json_encode($scores) : $scores,
            
            'interpretation' => "Profil kepribadian PAPI Kostick telah dianalisis sesuai standar dimensi."
        ]);

        $this->checkAndUpgradeStatus($testResult->jobApplication);

        return redirect()->route('seeker.papi.completed', $testResult->job_application_id);
    }

    public function autoSave(Request $request, $testId)
    {
        $testResult = PsychologicalTestResult::with('jobApplication')->find($testId);
        $application = $testResult?->jobApplication;

        if (
            !$testResult
            || !$application
            || $application->user_id !== auth()->id()
            || $testResult->test_type !== 'papi'
            || !$application->canSubmitPsychologicalTest('papi', $testResult->started_at)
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

    private function calculatePapiScore($answers)
    {
        // 20 Dimensi PAPI Kostick (Kosongkan dulu nilainya)
        $finalScores = [
            'G' => 0, 'L' => 0, 'I' => 0, 'T' => 0, 'V' => 0, 
            'S' => 0, 'R' => 0, 'D' => 0, 'C' => 0, 'E' => 0, 
            'N' => 0, 'A' => 0, 'P' => 0, 'X' => 0, 'B' => 0, 
            'O' => 0, 'Z' => 0, 'K' => 0, 'F' => 0, 'W' => 0
        ];

        // Jika tidak ada jawaban (misal user bypass form), kembalikan array skor kosong
        if (!$answers || !is_array($answers)) {
            return $finalScores;
        }

        // Ambil mapping dimensi (a dan b) dari database soal PAPI
        $questions = PsychologicalQuestion::where('test_type', 'papi')->get()->keyBy('question_number');

        foreach ($answers as $num => $choice) {
            if (!isset($questions[$num])) continue;

            // Pastikan pilihan dikonversi ke huruf kecil agar case-insensitive
            $choiceKey = strtolower($choice);

            // Ambil dimensi (huruf A-Z) sesuai dengan pilihan kandidat (a atau b)
            $dimension = null;
            if ($choiceKey === 'a') {
                $dimension = $questions[$num]->dimension_a;
            } elseif ($choiceKey === 'b') {
                $dimension = $questions[$num]->dimension_b;
            }

            // Jika dimensi valid dan ada di array $finalScores, tambahkan skornya (+1)
            if ($dimension && isset($finalScores[$dimension])) {
                $finalScores[$dimension]++;
            }
        }

        return $finalScores;
    }

    public function showCompleted(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);
        $application->loadMissing('job');
        $assessments = $application->buildAssessmentModules();

        return Inertia::render('Seeker/Tests/Completed', [
            'testName' => 'Tes PAPI Kostick',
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
        $papiResult = $application->psychologicalResults()
            ->where('test_type', 'papi')
            ->where('status', 'completed')
            ->first();

        if (!$papiResult) {
            return back()->with('error', 'Data tes PAPI tidak ditemukan atau belum selesai.');
        }

        $siteSettings = Company::first();
        $logoBase64 = null;
        if ($siteSettings && $siteSettings->company_logo && file_exists(public_path('storage/' . $siteSettings->company_logo))) {
            $path = public_path('storage/' . $siteSettings->company_logo);
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $pdf = Pdf::loadView('pdf.psychological.papi_pdf', compact('application', 'papiResult', 'siteSettings', 'logoBase64'))->setPaper('a4', 'portrait');
        $filename = 'Laporan_PAPI_' . $application->user->name . '.pdf';
        if (request()->query('stream') == 1 || request()->query('preview') == 1) {
            return $pdf->stream($filename);
        }
        return $pdf->download($filename);
    }
}