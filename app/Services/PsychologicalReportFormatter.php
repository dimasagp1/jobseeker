<?php

namespace App\Services;

use App\Models\JobApplication;
use App\Models\KraepelinTest;
use App\Models\PsychologicalTestResult;

class PsychologicalReportFormatter
{
    public static function formatKraepelin(?KraepelinTest $test, ?JobApplication $application = null): ?array
    {
        if (!$test || !$test->completed_at) {
            return null;
        }

        $chartData = is_string($test->results_chart) ? json_decode($test->results_chart, true) : $test->results_chart;
        if (!is_array($chartData)) {
            $chartData = [];
        }
        $chartData = array_values(array_map('intval', $chartData));

        $correct = (int) $test->total_correct;
        $answered = (int) $test->total_answered;
        $errors = max(0, $answered - $correct);
        $tianker = (int) $test->tianker;
        $skipped = max(0, $tianker - $errors);
        $accuracy = $answered > 0 ? round(($correct / $answered) * 100, 1) : 0.0;

        $panker = round((float) $test->panker, 2);
        $janker = (int) $test->janker;
        $ganker = round((float) $test->ganker, 2);

        $speedLabel = $panker >= 15 ? 'Tinggi (Cepat)' : ($panker >= 10 ? 'Sedang (Normal)' : 'Rendah (Lambat)');
        $speedTone = $panker >= 15 ? 'good' : ($panker >= 10 ? 'mid' : 'low');

        $accuracyLabel = $tianker <= 5 ? 'Sangat Teliti' : ($tianker <= 15 ? 'Cukup Teliti' : 'Perlu Perhatian');
        $accuracyTone = $tianker <= 5 ? 'good' : ($tianker <= 15 ? 'mid' : 'low');

        $consistencyLabel = $janker <= 5 ? 'Sangat Stabil' : ($janker <= 12 ? 'Stabil' : 'Fluktuatif');
        $consistencyTone = $janker <= 5 ? 'good' : ($janker <= 12 ? 'mid' : 'low');

        $enduranceLabel = $ganker >= 0.5 ? 'Meningkat (Sangat Baik)' : ($ganker >= 0 ? 'Stabil (Baik)' : 'Menurun (Lelah)');
        $enduranceTone = $ganker >= 0 ? 'good' : 'low';

        // 5 Phases (10 columns each)
        $phases = [];
        $totalCols = max(50, count($chartData));
        $step = max(1, (int) ceil($totalCols / 5));
        for ($i = 0; $i < 5; $i++) {
            $slice = array_slice($chartData, $i * $step, $step);
            $startCol = ($i * $step) + 1;
            $endCol = min($totalCols, ($i + 1) * $step);
            $phases[] = [
                'label' => "Kolom {$startCol}-{$endCol}",
                'short' => 'F' . ($i + 1),
                'avg' => count($slice) > 0 ? round(array_sum($slice) / count($slice), 1) : 0,
            ];
        }

        // Verdict calculation
        $scorePoints = 0;
        if ($panker >= 12) $scorePoints += 2; elseif ($panker >= 9) $scorePoints += 1;
        if ($tianker <= 10) $scorePoints += 2; elseif ($tianker <= 20) $scorePoints += 1;
        if ($janker <= 10) $scorePoints += 2; elseif ($janker <= 15) $scorePoints += 1;
        if ($ganker >= 0) $scorePoints += 2; elseif ($ganker >= -1.5) $scorePoints += 1;

        if ($scorePoints >= 6) {
            $verdict = ['label' => 'Direkomendasikan (Fit)', 'tone' => 'good', 'note' => 'Kinerja kerja cepat, teliti, stabil, dan tahan terhadap tekanan ritme kerja repetitif.'];
        } elseif ($scorePoints >= 4) {
            $verdict = ['label' => 'Dipertimbangkan (Marginal)', 'tone' => 'mid', 'note' => 'Performa cukup memadai namun terdapat 1–2 aspek ritme atau ketelitian yang perlu pendampingan.'];
        } else {
            $verdict = ['label' => 'Kurang Disarankan (Unfit)', 'tone' => 'low', 'note' => 'Kecepatan, ketelitian, atau ketahanan kerja di bawah ambang standar untuk tugas bertekanan tinggi.'];
        }

        $summary = sprintf(
            'Kandidat menunjukkan kecepatan kerja %s (rata-rata %.1f baris/kolom) dengan akurasi %.1f%% (%d kesalahan/terlewat). Stabilitas ritme tergolong %s (rentang %d), dan daya tahan kerja menunjukkan tren %s (slope %+.2f).',
            strtolower($speedLabel),
            $panker,
            $accuracy,
            $tianker,
            strtolower($consistencyLabel),
            $janker,
            strtolower($enduranceLabel),
            $ganker
        );

        return [
            'id' => $test->id,
            'completed_at' => $test->completed_at->translatedFormat('d M Y, H:i'),
            'panker' => $panker,
            'tianker' => $tianker,
            'janker' => $janker,
            'ganker' => $ganker,
            'total_correct' => $correct,
            'total_answered' => $answered,
            'total_errors' => $errors,
            'total_skipped' => $skipped,
            'accuracy' => $accuracy,
            'panker_pct' => (int) min(100, round(($panker / 25) * 100)),
            'accuracy_pct' => (int) round($accuracy),
            'janker_pct' => (int) max(10, min(100, round(100 - ($janker * 5)))),
            'endurance_pct' => (int) max(15, min(100, round(60 + ($ganker * 15)))),
            'metrics' => [
                ['code' => 'PANKER', 'name' => 'Kecepatan Kerja', 'value' => $panker . ' / kol', 'label' => $speedLabel, 'tone' => $speedTone, 'pct' => (int) min(100, round(($panker / 25) * 100)), 'desc' => 'Rata-rata jumlah penjumlahan benar yang dicapai per kolom.'],
                ['code' => 'TIANKER', 'name' => 'Ketelitian Kerja', 'value' => $accuracy . '% (' . $tianker . ' err)', 'label' => $accuracyLabel, 'tone' => $accuracyTone, 'pct' => (int) round($accuracy), 'desc' => 'Akurasi jawaban berdasarkan total kesalahan hitung dan angka terlewat.'],
                ['code' => 'JANKER', 'name' => 'Stabilitas Emosi', 'value' => $janker . ' poin', 'label' => $consistencyLabel, 'tone' => $consistencyTone, 'pct' => (int) max(10, min(100, round(100 - ($janker * 5)))), 'desc' => 'Selisih titik tertinggi dan terendah antar kolom (semakin kecil semakin stabil).'],
                ['code' => 'GANKER', 'name' => 'Ketahanan / Stamina', 'value' => ($ganker >= 0 ? '+' : '') . $ganker, 'label' => $enduranceLabel, 'tone' => $enduranceTone, 'pct' => (int) max(15, min(100, round(60 + ($ganker * 15)))), 'desc' => 'Perbandingan rata-rata paruh akhir terhadap paruh awal pengerjaan.'],
            ],
            'phases' => $phases,
            'results_chart' => $chartData,
            'verdict' => $verdict,
            'summary' => $summary,
            'pdf_url' => $application ? route('admin.applications.kraepelin-pdf', $application->id) : null,
            'preview_url' => $application ? route('admin.applications.kraepelin-pdf', ['application' => $application->id, 'preview' => 1]) : null,
        ];
    }

    public static function formatDisc(?PsychologicalTestResult $result, ?JobApplication $application = null): ?array
    {
        if (!$result) {
            return null;
        }

        $raw = $result->final_score ?? [];
        $data = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);

        $d = (int) ($data['D'] ?? 0);
        $i = (int) ($data['I'] ?? 0);
        $s = (int) ($data['S'] ?? 0);
        $c = (int) ($data['C'] ?? 0);

        $scores = ['D' => $d, 'I' => $i, 'S' => $s, 'C' => $c];
        arsort($scores);
        $keys = array_keys($scores);
        $primary = $keys[0];
        $secondary = $keys[1] ?? $keys[0];
        $maxAbs = max(24, abs($d), abs($i), abs($s), abs($c));

        $archetypes = [
            'DI' => ['The Pioneer / Achiever', 'Kompetitif, berorientasi hasil, cepat mengambil inisiatif, dan persuasif dalam mendorong target tim.', 'Bergerak cepat, menyukai tantangan baru, dan fokus pada pencapaian target.', 'Lugas, antusias, dan langsung ke inti permasalahan.'],
            'DC' => ['The Architect / Director', 'Memadukan dorongan hasil yang kuat dengan ketajaman analisis logis dan standar mutu tinggi.', 'Terukur, efisien, dan menuntut akurasi tinggi dalam eksekusi.', 'Rasional, berbasis data, dan to the point.'],
            'D'  => ['The Commander', 'Asertif, tegas, mandiri, dan fokus pada kendali hasil serta efisiensi keputusan.', 'Tegas, berorientasi tujuan, dan cepat memutuskan di bawah tekanan.', 'Singkat, instruksional, dan langsung pada solusi.'],
            'ID' => ['The Motivator', 'Energik, antusias, karismatik, dan pandai menggerakkan orang lain menuju visi bersama.', 'Dinamis, inovatif, dan menyukai kolaborasi aktif.', 'Persuasif, ekspresif, dan membangun semangat tim.'],
            'IS' => ['The Coach / Harmonizer', 'Hangat, empatik, ramah, dan menjaga keharmonisan serta keterlibatan seluruh anggota tim.', 'Kolaboratif, suportif, dan menciptakan lingkungan kerja kondusif.', 'Bersahabat, terbuka, dan pendengar yang baik.'],
            'I'  => ['The Inspirer', 'Komunikatif, optimis, dan mudah membangun jejaring relasi lintas divisi.', 'Interaktif, kreatif, dan nyaman dalam lingkungan dinamis.', 'Verbal, hangat, dan mudah mencairkan suasana.'],
            'SC' => ['The Specialist', 'Stabil, konsisten, presisi, dan sangat andal dalam menjalankan prosedur serta SOP baku.', 'Metodis, tenang, konsisten, dan minim kesalahan operasional.', 'Hati-hati, terstruktur, dan jelas.'],
            'S'  => ['The Steady Supporter', 'Tenang, sabar, loyal, dan menjaga kontinuitas kerja tim dalam jangka panjang.', 'Terjadwal, dapat diandalkan, dan tidak terburu-buru.', 'Kalem, sopan, dan suportif.'],
            'CS' => ['The Perfectionist', 'Analitis, berhati-hati, terorganisir rapi, dan memegang teguh standar kualitas kerja.', 'Sistematis, sangat detail, dan konsisten mengikuti standar.', 'Formal, presisi, dan berbasis bukti objektif.'],
            'C'  => ['The Analyst', 'Rasional, objektif, patuh pada aturan, dan mengutamakan kualitas serta akurasi data.', 'Mendalam, berbasis riset/data, dan independen.', 'Terstruktur, tepat, dan fokus pada fakta.'],
        ];

        $combo = $primary . $secondary;
        $picked = $archetypes[$combo] ?? $archetypes[$primary] ?? [
            'Adaptive / Balanced',
            'Memiliki kecenderungan perilaku yang fleksibel dan mampu menyesuaikan diri terhadap berbagai tuntutan peran.',
            'Adaptif terhadap ritme tim maupun target proyek.',
            'Kontekstual dan mudah menyesuaikan lawan bicara.',
        ];

        $toPct = fn ($val) => (int) max(8, min(100, round((($val + 24) / 48) * 100)));

        $factors = [
            ['code' => 'D', 'name' => 'Dominance', 'label' => 'Ketegasan & Pengambilan Keputusan', 'score' => $d, 'pct' => $toPct($d), 'color' => '#dc2626', 'desc' => 'Cara merespons tantangan, target ambisius, dan penyelesaian masalah.'],
            ['code' => 'I', 'name' => 'Influence', 'label' => 'Komunikasi & Pengaruh Sosial', 'score' => $i, 'pct' => $toPct($i), 'color' => '#d97706', 'desc' => 'Cara membangun relasi, membujuk, dan menumbuhkan antusiasme tim.'],
            ['code' => 'S', 'name' => 'Steadiness', 'label' => 'Stabilitas & Konsistensi', 'score' => $s, 'pct' => $toPct($s), 'color' => '#059669', 'desc' => 'Ritme kerja, kesabaran, loyalitas, dan konsistensi menjaga proses.'],
            ['code' => 'C', 'name' => 'Compliance', 'label' => 'Ketelitian & Kepatuhan SOP', 'score' => $c, 'pct' => $toPct($c), 'color' => '#2563eb', 'desc' => 'Kepatuhan terhadap prosedur, analisis objektif, dan standar mutu.'],
        ];

        return [
            'id' => $result->id,
            'completed_at' => $result->completed_at?->translatedFormat('d M Y, H:i') ?? '-',
            'primary' => $primary,
            'secondary' => $secondary,
            'combo' => $combo,
            'title' => $picked[0],
            'description' => $picked[1],
            'work_style' => $picked[2],
            'communication' => $picked[3],
            'interpretation' => $result->interpretation,
            'factors' => $factors,
            'scores' => ['D' => $d, 'I' => $i, 'S' => $s, 'C' => $c],
            'max_abs' => $maxAbs,
            'pdf_url' => $application ? route('admin.applications.disc-pdf', $application->id) : null,
            'preview_url' => $application ? route('admin.applications.disc-pdf', ['application' => $application->id, 'preview' => 1]) : null,
        ];
    }

    public static function formatMsdt(?PsychologicalTestResult $result, ?JobApplication $application = null): ?array
    {
        if (!$result) {
            return null;
        }

        $raw = $result->final_score ?? [];
        $data = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);

        $to = round((float) ($data['TO'] ?? 0), 2);
        $ro = round((float) ($data['RO'] ?? 0), 2);
        $e  = round((float) ($data['E'] ?? 0), 2);
        $style = trim(str_replace('"', '', (string) ($data['style'] ?? 'Deserter')));

        $styles = [
            'Executive'           => ['Executive (Eksekutif)', 'Efektivitas manajerial tinggi — mampu menyelaraskan target kerja ambisius sekaligus membina hubungan tim yang kuat.', 'Sangat ideal untuk posisi manajerial, lead, atau koordinator lintas fungsi.', 'good'],
            'Developer'           => ['Developer (Pembina)', 'Berorientasi tinggi pada pengembangan potensi anggota tim, coaching, dan membangun kepercayaan.', 'Cocok untuk peran team lead, HR, pelatihan, dan manajemen tim kolaboratif.', 'good'],
            'Benevolent Autocrat' => ['Benevolent Autocrat (Otokrat Bijak)', 'Fokus kuat pada pencapaian target dan efisiensi kerja, namun mampu mengarahkan tim secara persuasif.', 'Cocok untuk peran operasional dengan target ketat dan eksekusi cepat.', 'good'],
            'Bureaucrat'          => ['Bureaucrat (Birokrat)', 'Patuh terhadap SOP, tata kelola, dan kepastian sistem untuk menjaga konsistensi operasional.', 'Cocok untuk posisi QA, compliance, keuangan, dan administrasi terstruktur.', 'mid'],
            'Compromiser'         => ['Compromiser (Kompromis)', 'Peka terhadap aspirasi tim namun cenderung memilih jalan tengah saat menghadapi tekanan keputusan.', 'Perlu penguatan ketegasan dalam pengambilan keputusan kritis.', 'mid'],
            'Missionary'          => ['Missionary (Misionaris)', 'Mengutamakan keharmonisan suasana kerja, namun perlu keseimbangan lebih kuat terhadap deadline.', 'Cocok untuk peran relasi pelanggan atau support dengan target terpandu.', 'mid'],
            'Autocrat'            => ['Autocrat (Otokrat Murni)', 'Fokus mutlak pada instruksi dan penyelesaian tugas jangka pendek dengan pendekatan direktif.', 'Perlu pengembangan empati dan komunikasi dua arah dalam memimpin tim.', 'low'],
            'Deserter'            => ['Deserter (Pasif)', 'Cenderung menghindari konflik dan mengambil peran pasif dalam memberikan arahan tim.', 'Lebih cocok pada peran kontributor individual dengan supervisi jelas.', 'low'],
        ];

        $meta = $styles[$style] ?? [$style, $result->interpretation ?: 'Profil gaya kepemimpinan berdasarkan orientasi tugas, relasi, dan efektivitas.', 'Sesuaikan dengan tuntutan level manajerial posisi.', 'mid'];

        $normLevel = fn ($v) => $v >= 2.6 ? 'Tinggi' : ($v >= 1.8 ? 'Sedang' : 'Rendah');
        $toPct = fn ($v) => (int) max(8, min(100, round(($v / 4.0) * 100)));

        return [
            'id' => $result->id,
            'completed_at' => $result->completed_at?->translatedFormat('d M Y, H:i') ?? '-',
            'style' => $style,
            'title' => $meta[0],
            'description' => $meta[1],
            'recommendation' => $meta[2],
            'tone' => $meta[3],
            'to' => $to,
            'ro' => $ro,
            'e' => $e,
            'dimensions' => [
                ['code' => 'TO', 'name' => 'Task Orientation', 'label' => 'Orientasi Tugas', 'score' => $to, 'level' => $normLevel($to), 'pct' => $toPct($to), 'desc' => 'Fokus terhadap perencanaan, pengorganisasian, dan pencapaian target kerja.'],
                ['code' => 'RO', 'name' => 'Relationship Orientation', 'label' => 'Orientasi Hubungan', 'score' => $ro, 'level' => $normLevel($ro), 'pct' => $toPct($ro), 'desc' => 'Kepekaan terhadap komunikasi interpersonal, dukungan, dan kepercayaan tim.'],
                ['code' => 'E',  'name' => 'Effectiveness', 'label' => 'Efektivitas Manajerial', 'score' => $e, 'level' => $normLevel($e), 'pct' => $toPct($e), 'desc' => 'Ketepatan menerapkan gaya kepemimpinan sesuai situasi dan kebutuhan organisasi.'],
            ],
            'pdf_url' => $application ? route('admin.applications.msdt-pdf', $application->id) : null,
            'preview_url' => $application ? route('admin.applications.msdt-pdf', ['application' => $application->id, 'preview' => 1]) : null,
        ];
    }

    public static function formatPapi(?PsychologicalTestResult $result, ?JobApplication $application = null): ?array
    {
        if (!$result) {
            return null;
        }

        $raw = $result->final_score ?? [];
        $data = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);

        $catalog = [
            'G' => ['Role Hard Worker', 'Tekun & pekerja keras', 'Arah Kerja'],
            'N' => ['Need to Finish Task', 'Dorongan menuntaskan tugas', 'Arah Kerja'],
            'A' => ['Need to Achieve', 'Ambisi berprestasi & target', 'Arah Kerja'],
            'L' => ['Leadership Role', 'Inisiatif memimpin tim', 'Kepemimpinan'],
            'P' => ['Need to Control Others', 'Kebutuhan mengarahkan orang lain', 'Kepemimpinan'],
            'I' => ['Ease in Decision Making', 'Kelancaran mengambil keputusan', 'Kepemimpinan'],
            'T' => ['Pace / Working Speed', 'Tempo & ritme kerja cepat', 'Aktivitas'],
            'V' => ['Vigor / Energy', 'Energi fisik & keaktifan kerja', 'Aktivitas'],
            'X' => ['Need to be Noticed', 'Kebutuhan diapresiasi & diperhatikan', 'Relasi Sosial'],
            'S' => ['Social Extension', 'Keluasan pergaulan & komunikasi', 'Relasi Sosial'],
            'B' => ['Need to Belong to Groups', 'Kebutuhan bekerja dalam kelompok', 'Relasi Sosial'],
            'O' => ['Need for Closeness', 'Kedekatan & kehangatan interpersonal', 'Relasi Sosial'],
            'R' => ['Theoretical Type', 'Orientasi konsep & pemikiran analitis', 'Gaya Kerja'],
            'D' => ['Interest in Details', 'Ketelitian pada detail operasional', 'Gaya Kerja'],
            'C' => ['Organized Type', 'Keteraturan & perencanaan sistematis', 'Gaya Kerja'],
            'Z' => ['Need for Change', 'Keterbukaan terhadap variasi & inovasi', 'Temperamen'],
            'E' => ['Emotional Restraint', 'Pengendalian ekspresi emosi', 'Temperamen'],
            'K' => ['Need to be Forceful', 'Ketegasan menghadapi konflik', 'Temperamen'],
            'F' => ['Need to Support Authority', 'Loyalitas & dukungan pada atasan', 'Ketaatan'],
            'W' => ['Need for Rules & Supervision', 'Kepatuhan pada aturan & struktur', 'Ketaatan'],
        ];

        $items = [];
        $grouped = [];
        foreach ($catalog as $code => [$name, $desc, $group]) {
            $score = (int) ($data[$code] ?? 0);
            $level = $score >= 7 ? 'Tinggi' : ($score >= 4 ? 'Sedang' : 'Rendah');
            $tone = $score >= 7 ? 'good' : ($score >= 4 ? 'mid' : 'low');
            $entry = [
                'code' => $code,
                'name' => $name,
                'desc' => $desc,
                'group' => $group,
                'score' => $score,
                'level' => $level,
                'tone' => $tone,
                'pct' => (int) min(100, round(($score / 9) * 100)),
            ];
            $items[] = $entry;
            $grouped[$group][] = $entry;
        }

        $sorted = $items;
        usort($sorted, fn ($a, $b) => $b['score'] <=> $a['score']);
        $topStrengths = array_slice($sorted, 0, 4);

        return [
            'id' => $result->id,
            'completed_at' => $result->completed_at?->translatedFormat('d M Y, H:i') ?? '-',
            'interpretation' => $result->interpretation ?: 'Profil 20 dimensi PAPI Kostick memetakan keseimbangan antara peran kerja (Role) dan kebutuhan psikologis (Need) kandidat.',
            'items' => $items,
            'grouped' => $grouped,
            'top_strengths' => $topStrengths,
            'pdf_url' => $application ? route('admin.applications.papi-pdf', $application->id) : null,
            'preview_url' => $application ? route('admin.applications.papi-pdf', ['application' => $application->id, 'preview' => 1]) : null,
        ];
    }
}
