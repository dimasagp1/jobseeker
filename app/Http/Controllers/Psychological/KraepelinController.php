<?php

namespace App\Http\Controllers\Psychological;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\KraepelinTest;
use App\Models\Company;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class KraepelinController extends Controller
{
    public function showInstructions($applicationId)
    {
        $application = JobApplication::where('id', $applicationId)
            ->where('user_id', Auth::id())
            ->with('job.company')
            ->firstOrFail();

        if ($application->kraepelinTest()->whereNotNull('completed_at')->exists()) {
            return redirect()->route('seeker.kraepelin.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('kraepelin')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('kraepelin') ?? 'Akses tes ditolak atau sudah selesai.');
        }

        $inProgressTest = KraepelinTest::where('job_application_id', $application->id)
            ->whereNull('completed_at')
            ->first();

        return Inertia::render('Seeker/Tests/KraepelinInstructions', [
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'isInProgress' => (bool) $inProgressTest,
            'startUrl' => route('seeker.kraepelin.start', $application->id),
            'backUrl' => $application->getTestHubUrl(),
        ]);
    }

    public function startTest($applicationId)
    {
        $application = JobApplication::where('id', $applicationId)
            ->where('user_id', Auth::id())
            ->with('job')
            ->firstOrFail();

        if ($application->kraepelinTest()->whereNotNull('completed_at')->exists()) {
            return redirect()->route('seeker.kraepelin.completed', $application->id);
        }

        if (!$application->canAccessPsychologicalTest('kraepelin')) {
            return redirect($application->getTestHubUrl())
                ->with('error', $application->getTestAccessBlockedReason('kraepelin') ?? 'Tes tidak tersedia.');
        }

        $test = KraepelinTest::where('job_application_id', $application->id)
            ->whereNull('completed_at')
            ->first();

        if (!$test) {
            KraepelinTest::where('job_application_id', $application->id)->delete();

            $application->update(['status' => JobApplication::STATUS_TEST_IN_PROGRESS]);

            $generatedQuestions = [];
            for ($i = 0; $i < 50; $i++) {
                $column = [];
                for ($j = 0; $j < 40; $j++) {
                    $column[] = rand(0, 9);
                }
                $generatedQuestions[] = $column;
            }

            $test = KraepelinTest::create([
                'job_application_id' => $application->id,
                'questions' => $generatedQuestions,
                'started_at' => now(),
            ]);
        }

        $questions = is_string($test->questions) ? json_decode($test->questions, true) : $test->questions;
        $saved = is_string($test->answers) ? json_decode($test->answers, true) : $test->answers;

        return Inertia::render('Seeker/Tests/KraepelinTest', [
            'application' => [
                'id' => $application->id,
                'job_title' => $application->display_title,
                'is_internal_assessment' => $application->isInternalAssessment(),
            ],
            'testId' => $test->id,
            'questions' => $questions ?? [],
            'savedAnswers' => is_array($saved) ? $saved : [],
            'submitUrl' => route('seeker.kraepelin.submit', $test->id),
            'autoSaveUrl' => route('seeker.kraepelin.autosave', $test->id),
            'refreshCsrfUrl' => route('seeker.session.refresh-csrf'),
            'columnTimeLimit' => 30,
        ]);
    }

    private function checkAndUpgradeStatus($application)
    {
        $application->checkAndUpdateTestStatus();
    }

    public function autoSave(Request $request, $testId)
    {
        $test = KraepelinTest::with('jobApplication')->find($testId);
        $application = $test?->jobApplication;

        if (
            !$test
            || !$application
            || $application->user_id !== Auth::id()
            || !$application->canSubmitPsychologicalTest('kraepelin', $test->started_at)
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses tes tidak diizinkan atau sedang dikunci.',
            ], 403);
        }

        if ($test->completed_at !== null) {
            return response()->json([
                'status' => 'completed',
                'redirect' => route('seeker.kraepelin.completed', $test->job_application_id),
            ]);
        }

        $userAnswers = $request->input('answers', []);
        if (is_string($userAnswers)) {
            $userAnswers = json_decode($userAnswers, true);
        }

        if (!is_array($userAnswers)) {
            $userAnswers = [];
        }

        $test->update([
            'answers' => $userAnswers,
            'total_answered' => count($userAnswers),
        ]);

        return response()->json([
            'status' => 'success',
            'saved_count' => count($userAnswers),
            'csrf_token' => csrf_token(),
        ]);
    }

    public function submitTest(Request $request, $testId)
    {
        DB::beginTransaction();
        try {
            $test = KraepelinTest::with('jobApplication')->findOrFail($testId);
            $application = $test->jobApplication;

            if (!$application || $application->user_id !== Auth::id()) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => 'Akses tidak diizinkan.'], 403);
            }

            if ($test->completed_at !== null) {
                DB::rollBack();
                return response()->json([
                    'status' => 'success',
                    'redirect' => route('seeker.kraepelin.completed', $test->job_application_id),
                ]);
            }

            if (!$application->canSubmitPsychologicalTest('kraepelin', $test->started_at)) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => $application->getTestAccessBlockedReason('kraepelin') ?? 'Akses tes tidak tersedia.',
                ], 403);
            }

            $userAnswers = $request->input('answers', []);
            if (is_string($userAnswers)) {
                $userAnswers = json_decode($userAnswers, true);
            }

            $questions = $test->questions;

            $resultsPerColumn = [];
            $totalCorrect = 0;
            $totalError = 0;
            $totalSkipped = 0;

            foreach ($questions as $colIndex => $column) {
                $maxRowFilled = -1;

                for ($r = count($column) - 2; $r >= 0; $r--) {
                    $key = "{$colIndex}-{$r}";
                    if (isset($userAnswers[$key]) && $userAnswers[$key] !== "") {
                        $maxRowFilled = $r;
                        break;
                    }
                }

                if ($maxRowFilled !== -1) {
                    for ($r = 0; $r <= $maxRowFilled; $r++) {
                        $key = "{$colIndex}-{$r}";
                        $correctSum = ($column[$r] + $column[$r + 1]) % 10;

                        if (!isset($userAnswers[$key]) || $userAnswers[$key] === "") {
                            $totalSkipped++;
                        } else {
                            if ((int) $userAnswers[$key] === $correctSum) {
                                $totalCorrect++;
                            } else {
                                $totalError++;
                            }
                        }
                    }
                    $resultsPerColumn[] = $maxRowFilled + 1;
                } else {
                    $resultsPerColumn[] = 0;
                }
            }

            $totalCols = count($resultsPerColumn);
            $panker = array_sum($resultsPerColumn) / $totalCols;
            $tianker = $totalError + $totalSkipped;
            $janker = max($resultsPerColumn) - min($resultsPerColumn);

            $half = floor($totalCols / 2);
            if ($half > 0) {
                $avgFirst = array_sum(array_slice($resultsPerColumn, 0, $half)) / $half;
                $avgSecond = array_sum(array_slice($resultsPerColumn, $half)) / ($totalCols - $half);
                $ganker = $avgSecond - $avgFirst;
            } else {
                $ganker = 0;
            }

            $test->update([
                'answers' => $userAnswers,
                'results_chart' => $resultsPerColumn,
                'panker' => $panker,
                'tianker' => $tianker,
                'janker' => $janker,
                'ganker' => $ganker,
                'total_correct' => $totalCorrect,
                'total_answered' => $totalCorrect + $totalError,
                'completed_at' => now(),
            ]);

            $this->checkAndUpgradeStatus($test->jobApplication);

            DB::commit();
            return response()->json([
                'status' => 'success',
                'redirect' => route('seeker.kraepelin.completed', $test->job_application_id),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Kraepelin Submit Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan sistem.'], 500);
        }
    }

    public function showCompleted($applicationId)
    {
        $application = JobApplication::where('id', $applicationId)
            ->where('user_id', Auth::id())
            ->with(['kraepelinTest', 'job'])
            ->firstOrFail();

        $test = $application->kraepelinTest;

        if (!$test || !$test->completed_at) {
            return redirect()->route('seeker.dashboard')->with('error', 'Hasil tes belum tersedia.');
        }

        $assessments = $application->buildAssessmentModules();

        return Inertia::render('Seeker/Tests/Completed', [
            'testName' => 'Tes Kraepelin',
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
        $application->load(['kraepelinTest', 'user', 'job.company']);
        $test = $application->kraepelinTest;

        if (!$test || !$test->completed_at) {
            return back()->with('error', 'Data tes tidak lengkap.');
        }

        $siteSettings = Company::first();
        $logoBase64 = null;
        if ($siteSettings && $siteSettings->company_logo && file_exists(public_path('storage/' . $siteSettings->company_logo))) {
            $path = public_path('storage/' . $siteSettings->company_logo);
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $analysis = [
            'speed' => $this->getLabel($test->panker, 10, 15),
            'accuracy' => $test->tianker < 5 ? 'Sangat Baik' : ($test->tianker < 15 ? 'Baik' : 'Perlu Perhatian'),
            'consistency' => $test->janker < 5 ? 'Sangat Stabil' : ($test->janker < 10 ? 'Stabil' : 'Fluktuatif'),
            'endurance' => $test->ganker >= 0 ? 'Meningkat/Stabil' : 'Menurun (Mudah Lelah)',
        ];

        $pdf = Pdf::loadView('pdf.psychological.kraepelin_pdf', compact('application', 'test', 'analysis', 'siteSettings', 'logoBase64'))->setPaper('a4', 'portrait');
        $filename = 'Laporan_Kraepelin_' . $application->user->name . '.pdf';
        if (request()->query('stream') == 1 || request()->query('preview') == 1) {
            return $pdf->stream($filename);
        }
        return $pdf->download($filename);
    }

    private function getLabel($val, $low, $high)
    {
        if ($val < $low) return 'Rendet (Rendah)';
        if ($val > $high) return 'Cepat (Tinggi)';
        return 'Normal (Sedang)';
    }
}
