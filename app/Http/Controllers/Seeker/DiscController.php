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

class DiscController extends Controller
{
    public function showInstructions(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);

        if ($application->psychologicalResults()->where('test_type', 'disc')->where('status', 'completed')->exists()) {
            return redirect()->route('seeker.disc.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('disc')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('disc') ?? 'Akses tes tidak tersedia.');
        }

        $application->loadMissing('job');

        $inProgressTest = $application->psychologicalResults()
            ->where('test_type', 'disc')
            ->where('status', '!=', 'completed')
            ->first();

        $remainingSeconds = null;
        if ($inProgressTest && $inProgressTest->started_at) {
            $endTime = Carbon::parse($inProgressTest->started_at)->addMinutes(15);
            $remainingSeconds = max(0, (int) Carbon::now()->diffInSeconds($endTime, false));
        }

        return Inertia::render('Seeker/Tests/Instructions', [
            'testType' => 'disc',
            'moduleLabel' => 'Modul 2 · D.I.S.C.',
            'title' => 'Petunjuk Psikotes D.I.S.C.',
            'subtitle' => 'Personal Profile Analysis',
            'durationLabel' => '15 Menit',
            'questionCountLabel' => '24 Nomor',
            'formatLabel' => 'Paling & Kurang',
            'rules' => [
                'Terdapat 24 kelompok pernyataan, masing-masing terdiri dari 4 pernyataan perilaku.',
                'Pilih satu pernyataan yang Paling (P) menggambarkan diri Anda pada setiap nomor.',
                'Pilih satu pernyataan yang Kurang (K) menggambarkan diri Anda pada pernyataan yang berbeda.',
                'Setiap nomor wajib memiliki tepat 1 pilihan P dan 1 pilihan K sebelum dikirim.',
                'Jawab secara spontan berdasarkan kecenderungan alami Anda—tidak ada jawaban benar atau salah.',
            ],
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'isInProgress' => (bool) $inProgressTest,
            'remainingSeconds' => $remainingSeconds,
            'startUrl' => route('seeker.disc.start', $application->id),
            'backUrl' => $application->getTestHubUrl(),
        ]);
    }

    public function startTest(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);

        if ($application->psychologicalResults()->where('test_type', 'disc')->where('status', 'completed')->exists()) {
            return redirect()->route('seeker.disc.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('disc')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('disc') ?? 'Akses tes tidak tersedia.');
        }

        $application->loadMissing('job');

        PsychologicalQuestion::ensureSeededFor('disc');

        $questions = PsychologicalQuestion::disc()
            ->orderBy('question_number')
            ->get()
            ->map(function ($q) {
                $opts = is_array($q->question_text) ? $q->question_text : json_decode($q->question_text, true);
                return [
                    'id' => $q->id,
                    'number' => (int) $q->question_number,
                    'options' => is_array($opts) ? array_values($opts) : [],
                ];
            })
            ->values();

        $testResult = PsychologicalTestResult::firstOrCreate([
            'job_application_id' => $application->id,
            'user_id' => auth()->id(),
            'test_type' => 'disc',
        ], [
            'status' => 'in_progress',
            'started_at' => Carbon::now(),
        ]);

        $durationInMinutes = 15;
        $endTime = Carbon::parse($testResult->started_at)->addMinutes($durationInMinutes);
        $remainingSeconds = Carbon::now()->diffInSeconds($endTime, false);

        $application->update(['status' => JobApplication::STATUS_TEST_IN_PROGRESS]);

        $saved = is_string($testResult->answers) ? json_decode($testResult->answers, true) : $testResult->answers;

        return Inertia::render('Seeker/Tests/DiscTest', [
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'testId' => $testResult->id,
            'questions' => $questions,
            'savedAnswers' => is_array($saved) ? $saved : [],
            'remainingSeconds' => max(0, (int) $remainingSeconds),
            'submitUrl' => route('seeker.disc.submit', $testResult->id),
            'autoSaveUrl' => route('seeker.disc.autosave', $testResult->id),
            'refreshCsrfUrl' => route('seeker.session.refresh-csrf'),
        ]);
    }

    public function submitTest(Request $request, $testId)
    {
        $testResult = PsychologicalTestResult::with('jobApplication')->findOrFail($testId);
        $application = $testResult->jobApplication;
        abort_if(!$application || $application->user_id !== auth()->id() || $testResult->test_type !== 'disc', 403);

        if ($testResult->status === 'completed') {
            return redirect()->route('seeker.disc.completed', $application->id);
        }

        if (!$application->canSubmitPsychologicalTest('disc', $testResult->started_at)) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('disc') ?? 'Akses tes tidak tersedia.');
        }

        // Logic hitung skor
        $analysis = $this->calculateDiscScore($request->answers);

        $testResult->update([
            // Tidak perlu json_encode karena di Model sudah di-cast sebagai 'array'
            'answers' => $request->answers, 
            'status' => 'completed',
            'completed_at' => Carbon::now(),
            
            // KEMBALIKAN KE final_score (Sesuai dengan Database)
            'final_score' => $analysis['totals'],
            
            'interpretation' => $analysis['interpretation']
        ]);

        $this->checkAndUpgradeStatus($testResult->jobApplication);

        return redirect()->route('seeker.disc.completed', $testResult->job_application_id);
    }

    public function autoSave(Request $request, $testId)
    {
        $testResult = PsychologicalTestResult::with('jobApplication')->find($testId);
        $application = $testResult?->jobApplication;

        if (
            !$testResult
            || !$application
            || $application->user_id !== auth()->id()
            || $testResult->test_type !== 'disc'
            || !$application->canSubmitPsychologicalTest('disc', $testResult->started_at)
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

    private function calculateDiscScore($answers)
    {
        // 1. Inisialisasi Skor Mentah (Raw Score)
        $scoreP = ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0, '*' => 0]; // * = Invalid/Bintang
        $scoreK = ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0, '*' => 0];

        $questions = PsychologicalQuestion::where('test_type', 'disc')->get()->keyBy('question_number');

        if (!$answers) {
            return ['totals' => ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0], 'interpretation' => 'Data jawaban kosong'];
        }

        // 2. Hitung Jawaban (Scoring)
        foreach ($answers as $num => $choice) {
            if (!isset($questions[$num])) continue;

            $mappingP = json_decode($questions[$num]->dimension_p, true);
            $mappingK = json_decode($questions[$num]->dimension_k, true);

            // Hitung Most (Paling Menggambarkan - P)
            if (isset($choice['p'])) {
                $valP = $mappingP[$choice['p']] ?? '*';
                if (isset($scoreP[$valP])) $scoreP[$valP]++;
            }

            // Hitung Least (Paling Tidak Menggambarkan - K)
            if (isset($choice['k'])) {
                $valK = $mappingK[$choice['k']] ?? '*';
                if (isset($scoreK[$valK])) $scoreK[$valK]++;
            }
        }

        // 3. Hitung Selisih (Graph 3 - Composite / Synthesis)
        // Rumus Asli: P - K
        // Hasilnya bisa minus (contoh: D Most = 2, D Least = 10, maka Change = -8)
        $rawChange = [
            'D' => $scoreP['D'] - $scoreK['D'],
            'I' => $scoreP['I'] - $scoreK['I'],
            'S' => $scoreP['S'] - $scoreK['S'],
            'C' => $scoreP['C'] - $scoreK['C'],
        ];

        // 4. Konversi ke Skala DISC (0 - 40) Menggunakan Interpolasi
        // Di tes DISC standar (24 soal), rentang maksimal untuk P-K secara teoritis adalah -24 sampai +24.
        // Namun, dalam kenyataannya, sangat jarang (hampir mustahil) seseorang mendapat skor ekstrim murni +24 atau -24 di satu faktor.
        // Rentang wajar (norma) biasanya berada di kisaran -15 (sangat rendah) hingga +15 (sangat tinggi).
        
        $totals = [];
        foreach ($rawChange as $trait => $score) {
            // Batasi skor ekstrim (clipping) agar tidak merusak perhitungan
            $score = max(-15, min(15, $score));

            // Konversi dari rentang [-15, 15] ke rentang [0, 40]
            // Rumus: ((Score - MinRange) / (MaxRange - MinRange)) * SkalaBaru
            // ((Score - (-15)) / (15 - (-15))) * 40 => ((Score + 15) / 30) * 40
            
            $converted = round((($score + 15) / 30) * 40);
            
            // Pastikan tidak ada yang kurang dari 0 atau lebih dari 40
            $totals[$trait] = (int) max(0, min(40, $converted));
        }

        return [
            'totals' => $totals,
            'interpretation' => "Analisis DISC: D=" . $totals['D'] . ", I=" . $totals['I'] . ", S=" . $totals['S'] . ", C=" . $totals['C']
        ];
    }

    private function checkAndUpgradeStatus($application)
    {
        $application->checkAndUpdateTestStatus();
    }

    public function showCompleted(JobApplication $application)
    {
        abort_if($application->user_id !== auth()->id(), 403);
        $application->loadMissing('job');
        $assessments = $application->buildAssessmentModules();

        return Inertia::render('Seeker/Tests/Completed', [
            'testName' => 'Tes D.I.S.C.',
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
        $discResult = $application->psychologicalResults()
            ->where('test_type', 'disc')
            ->where('status', 'completed')
            ->first();

        if (!$discResult) {
            return back()->with('error', 'Data tes DISC tidak ditemukan atau belum selesai.');
        }

        $siteSettings = Company::first();
        $logoBase64 = null;
        if ($siteSettings && $siteSettings->company_logo && file_exists(public_path('storage/' . $siteSettings->company_logo))) {
            $path = public_path('storage/' . $siteSettings->company_logo);
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $pdf = Pdf::loadView('pdf.psychological.disc_pdf', compact('application', 'discResult', 'siteSettings', 'logoBase64'))->setPaper('a4', 'portrait');
        $filename = 'Laporan_DISC_' . $application->user->name . '.pdf';
        if (request()->query('stream') == 1 || request()->query('preview') == 1) {
            return $pdf->stream($filename);
        }
        return $pdf->download($filename);
    }
}