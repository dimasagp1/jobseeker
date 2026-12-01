<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kraepelin - {{ $application->user->name }}</title>
    @include('pdf.psychological._styles')
</head>
<body>
@php
    $kra = \App\Services\PsychologicalReportFormatter::formatKraepelin($test, $application);
    $maxPhase = max(10, ...array_column($kra['phases'], 'avg'));
@endphp

@include('pdf.psychological._header', [
    'reportSubtitle' => 'Executive Summary · Laporan Psikometri Kraepelin',
    'metaRightLabel' => 'ID / Selesai',
    'metaRightValue' => 'KR-' . $test->id . ' · ' . ($kra['completed_at'] ?? '-'),
])

<div class="callout callout-{{ $kra['verdict']['tone'] }}">
    <table>
        <tr>
            <td>
                <div style="font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.7px; color: #52525b;">Kesimpulan Rekomendasi Kraepelin</div>
                <div style="font-size: 14px; font-weight: bold; margin: 2px 0;">{{ $kra['verdict']['label'] }}</div>
                <div style="font-size: 9px; color: #3f3f46;">{{ $kra['verdict']['note'] }}</div>
            </td>
            <td style="width: 110px; text-align: right; vertical-align: middle;">
                <div style="font-size: 8px; color: #52525b;">Akurasi Total</div>
                <div style="font-size: 18px; font-weight: bold;">{{ $kra['accuracy'] }}%</div>
            </td>
        </tr>
    </table>
</div>

<div class="sec-head">A. Ringkasan Narasi Evaluasi</div>
<div class="callout">
    {{ $kra['summary'] }}
</div>

<div class="sec-head">B. Empat Indikator Kinerja Utama (P-T-J-G)</div>
<table class="kpi-grid">
    @foreach(array_chunk($kra['metrics'], 2) as $row)
        <tr>
            @foreach($row as $m)
                <td class="kpi-card" style="width: 50%;">
                    <table>
                        <tr>
                            <td>
                                <div class="kpi-code">{{ $m['code'] }}</div>
                                <div class="kpi-name">{{ $m['name'] }}</div>
                            </td>
                            <td style="text-align: right; vertical-align: top;">
                                <span class="badge badge-{{ $m['tone'] }}">{{ $m['label'] }}</span>
                            </td>
                        </tr>
                    </table>
                    <div class="kpi-val">{{ $m['value'] }}</div>
                    <div class="bar-track"><div class="bar-fill bar-{{ $m['tone'] }}" style="width: {{ $m['pct'] }}%;"></div></div>
                    <div class="kpi-desc">{{ $m['desc'] }}</div>
                </td>
            @endforeach
        </tr>
    @endforeach
</table>

<div class="sec-head">C. Grafik Konsistensi 5 Fase (Kolom 1 s/d 50)</div>
<table class="phase-table avoid-break">
    <tr>
        @foreach($kra['phases'] as $ph)
            @php $h = max(8, (int) round(($ph['avg'] / $maxPhase) * 62)); @endphp
            <td style="width: 20%;">
                <div style="font-size: 9px; font-weight: bold; margin-bottom: 3px;">{{ $ph['avg'] }}</div>
                <div class="phase-bar" style="height: {{ $h }}px;"></div>
                <div style="font-size: 8px; color: #52525b; margin-top: 4px;">{{ $ph['label'] }}</div>
            </td>
        @endforeach
    </tr>
</table>

<div class="sec-head">D. Rincian Statistik Pengerjaan</div>
<table class="data-table">
    <thead>
        <tr>
            <th>Total Dijawab</th>
            <th>Jawaban Benar</th>
            <th>Kesalahan Hitung</th>
            <th>Angka Terlewat</th>
            <th>Akurasi</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>{{ $kra['total_answered'] }}</strong></td>
            <td><strong>{{ $kra['total_correct'] }}</strong></td>
            <td>{{ $kra['total_errors'] }}</td>
            <td>{{ $kra['total_skipped'] }}</td>
            <td><strong>{{ $kra['accuracy'] }}%</strong></td>
        </tr>
    </tbody>
</table>

<div class="footer">
    <table>
        <tr>
            <td>{{ $siteSettings->company_name ?? 'HerbaTech' }} · Laporan Psikometri Rahasia</td>
            <td style="text-align: right;">Modul Kraepelin · {{ $application->user->name }}</td>
        </tr>
    </table>
</div>
</body>
</html>
