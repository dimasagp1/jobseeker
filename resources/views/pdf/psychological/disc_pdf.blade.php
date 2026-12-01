<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan DISC - {{ $application->user->name }}</title>
    @include('pdf.psychological._styles')
</head>
<body>
@php
    $disc = \App\Services\PsychologicalReportFormatter::formatDisc($discResult, $application);
@endphp

@include('pdf.psychological._header', [
    'reportSubtitle' => 'Executive Summary · Laporan Profil Perilaku DISC',
    'metaRightLabel' => 'ID / Selesai',
    'metaRightValue' => 'DISC-' . $discResult->id . ' · ' . ($disc['completed_at'] ?? '-'),
])

<div class="callout callout-accent">
    <table>
        <tr>
            <td>
                <span class="badge badge-brand">Profil Dominan {{ $disc['combo'] }}</span>
                <div style="font-size: 16px; font-weight: bold; margin: 4px 0 3px 0; color: #09090b;">{{ $disc['title'] }}</div>
                <div style="font-size: 9.5px; color: #3f3f46;">{{ $disc['description'] }}</div>
            </td>
        </tr>
    </table>
</div>

<div class="sec-head">A. Analisis Gaya Kerja & Komunikasi</div>
<table class="kpi-grid">
    <tr>
        <td class="kpi-card" style="width: 50%;">
            <div class="kpi-code">Gaya Kerja</div>
            <div style="font-size: 9.5px; color: #27272a; margin-top: 4px;">{{ $disc['work_style'] }}</div>
        </td>
        <td class="kpi-card" style="width: 50%;">
            <div class="kpi-code">Gaya Komunikasi</div>
            <div style="font-size: 9.5px; color: #27272a; margin-top: 4px;">{{ $disc['communication'] }}</div>
        </td>
    </tr>
</table>

<div class="sec-head">B. Profil Skor Empat Faktor DISC</div>
<table class="kpi-grid">
    @foreach(array_chunk($disc['factors'], 2) as $row)
        <tr>
            @foreach($row as $f)
                <td class="kpi-card" style="width: 50%; border-left: 3px solid {{ $f['color'] }};">
                    <table>
                        <tr>
                            <td>
                                <div class="kpi-code">Faktor {{ $f['code'] }}</div>
                                <div class="kpi-name">{{ $f['name'] }} — {{ $f['label'] }}</div>
                            </td>
                            <td style="text-align: right; vertical-align: top;">
                                <span style="font-size: 14px; font-weight: bold; color: {{ $f['color'] }};">{{ $f['score'] }}</span>
                            </td>
                        </tr>
                    </table>
                    <div class="bar-track" style="margin-top: 5px;">
                        <div class="bar-fill" style="width: {{ $f['pct'] }}%; background: {{ $f['color'] }};"></div>
                    </div>
                    <div class="kpi-desc">{{ $f['desc'] }}</div>
                </td>
            @endforeach
        </tr>
    @endforeach
</table>

@if(!empty($disc['interpretation']))
    <div class="sec-head">C. Catatan Interpretasi Tambahan</div>
    <div class="callout">{{ $disc['interpretation'] }}</div>
@endif

<div class="footer">
    <table>
        <tr>
            <td>{{ $siteSettings->company_name ?? 'HerbaTech' }} · Laporan Psikometri Rahasia</td>
            <td style="text-align: right;">Modul DISC · {{ $application->user->name }}</td>
        </tr>
    </table>
</div>
</body>
</html>
