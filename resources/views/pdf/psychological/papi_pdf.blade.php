<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan PAPI Kostick - {{ $application->user->name }}</title>
    @include('pdf.psychological._styles')
</head>
<body>
@php
    $papi = \App\Services\PsychologicalReportFormatter::formatPapi($papiResult, $application);
@endphp

@include('pdf.psychological._header', [
    'reportSubtitle' => 'Executive Summary · Laporan 20 Dimensi PAPI Kostick',
    'metaRightLabel' => 'ID / Selesai',
    'metaRightValue' => 'PAPI-' . $papiResult->id . ' · ' . ($papi['completed_at'] ?? '-'),
])

<div class="sec-head" style="margin-top: 0;">A. Empat Dimensi Paling Menonjol</div>
<table class="kpi-grid">
    <tr>
        @foreach($papi['top_strengths'] as $top)
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-code">{{ $top['group'] }}</div>
                <div class="kpi-name">{{ $top['code'] }} · {{ $top['name'] }}</div>
                <div class="kpi-val">{{ $top['score'] }}/9</div>
                <div class="bar-track"><div class="bar-fill" style="width: {{ $top['pct'] }}%;"></div></div>
            </td>
        @endforeach
    </tr>
</table>

<div class="sec-head">B. Profil Lengkap 20 Dimensi Peran & Kebutuhan Kerja</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width: 7%; text-align: center;">Kode</th>
            <th style="width: 15%;">Klaster</th>
            <th style="width: 25%;">Dimensi</th>
            <th style="width: 27%;">Deskripsi Aspek</th>
            <th style="width: 16%;">Visual Skala</th>
            <th style="width: 10%; text-align: center;">Skor</th>
        </tr>
    </thead>
    <tbody>
        @foreach($papi['items'] as $item)
            <tr>
                <td style="text-align: center; font-weight: bold;">{{ $item['code'] }}</td>
                <td class="muted">{{ $item['group'] }}</td>
                <td><strong>{{ $item['name'] }}</strong></td>
                <td class="muted">{{ $item['desc'] }}</td>
                <td>
                    <div class="bar-track">
                        <div class="bar-fill bar-{{ $item['tone'] }}" style="width: {{ $item['pct'] }}%;"></div>
                    </div>
                </td>
                <td style="text-align: center;">
                    <span class="badge badge-{{ $item['tone'] }}">{{ $item['score'] }}/9</span>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="callout avoid-break">
    <strong style="display: block; margin-bottom: 3px;">Ringkasan Karakteristik Kerja</strong>
    <span style="color: #3f3f46;">{{ $papi['interpretation'] }}</span>
</div>

<div class="footer">
    <table>
        <tr>
            <td>{{ $siteSettings->company_name ?? 'HerbaTech' }} · Laporan Psikometri Rahasia</td>
            <td style="text-align: right;">Modul PAPI Kostick · {{ $application->user->name }}</td>
        </tr>
    </table>
</div>
</body>
</html>
