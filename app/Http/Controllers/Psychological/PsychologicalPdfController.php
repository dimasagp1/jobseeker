<?php

namespace App\Http\Controllers\Psychological;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobApplication;
use Barryvdh\DomPDF\Facade\Pdf;

class PsychologicalPdfController extends Controller
{
    public function downloadAll(JobApplication $application)
    {
        $application->load(['user', 'job.company', 'kraepelinTest']);

        $kraepelinTest = $application->kraepelinTest;
        $discResult = $application->psychologicalResults()->where('test_type', 'disc')->where('status', 'completed')->first();
        $msdtResult = $application->psychologicalResults()->where('test_type', 'msdt')->where('status', 'completed')->first();
        $papiResult = $application->psychologicalResults()->where('test_type', 'papi')->where('status', 'completed')->first();

        if (!$kraepelinTest && !$discResult && !$msdtResult && !$papiResult) {
            return back()->with('error', 'Belum ada data tes psikotes yang diselesaikan kandidat.');
        }

        $siteSettings = Company::first();
        $logoBase64 = null;
        if ($siteSettings && $siteSettings->company_logo && file_exists(public_path('storage/' . $siteSettings->company_logo))) {
            $path = public_path('storage/' . $siteSettings->company_logo);
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $pdf = Pdf::loadView('pdf.psychological.all_psychological_pdf', compact(
            'application',
            'kraepelinTest',
            'discResult',
            'msdtResult',
            'papiResult',
            'siteSettings',
            'logoBase64'
        ))->setPaper('a4', 'portrait');

        $filename = 'Laporan_Lengkap_Psikotes_' . $application->user->name . '.pdf';

        if (request()->query('stream') == 1 || request()->query('preview') == 1) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }
}
