<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan MSDT - {{ $application->user->name }}</title>
    @include('pdf.psychological._styles')
</head>
<body>
@php
    $msdt = \App\Services\PsychologicalReportFormatter::formatMsdt($msdtResult, $application);
@endphp

@include('pdf.psychological._header', [
    'reportSubtitle' => 'Executive Summary · Laporan Gaya Kepemimpinan MSDT',
    'metaRightLabel' => 'ID / Selesai',
    'metaRightValue' => 'MSDT-' . $msdtResult->id . ' · ' . ($msdt['completed_at'] ?? '-'),
])

<div class="callout callout-{{ $msdt['tone'] }}">
    <span class="badge badge-{{ $msdt['tone'] }}">Profil Kepemimpinan Reddin</span>
    <div style="font-size: 16px; font-weight: bold; margin: 4px 0 3px 0;">{{ $msdt['title'] }}</div>
    <div style="font-size: 9.5px; color: #27272a;">{{ $msdt['description'] }}</div>
    <div style="font-size: 9px; margin-top: 6px; font-weight: bold;">Rekomendasi Penempatan: {{ $msdt['recommendation'] }}</div>
</div>

<div class="sec-head">A. Tiga Dimensi Metrik Kepemimpinan (Skala 0 – 4.0)</div>
@foreach($msdt['dimensions'] as $d)
    <div class="callout avoid-break" style="margin-bottom: 8px;">
        <table>
            <tr>
                <td>
                    <strong>{{ $d['code'] }} — {{ $d['name'] }}</strong>
                    <span class="muted">({{ $d['label'] }})</span>
                </td>
                <td style="text-align: right;">
                    <strong style="font-size: 11px;">{{ $d['score'] }} / 4.0</strong>
                    <span class="badge badge-brand" style="margin-left: 5px;">{{ $d['level'] }}</span>
                </td>
            </tr>
        </table>
        <div class="bar-track" style="margin: 6px 0 4px 0;">
            <div class="bar-fill" style="width: {{ $d['pct'] }}%;"></div>
        </div>
        <div style="font-size: 8.8px; color: #52525b;">{{ $d['desc'] }}</div>
    </div>
@endforeach

<div class="footer">
    <table>
        <tr>
            <td>{{ $siteSettings->company_name ?? 'HerbaTech' }} · Laporan Psikometri Rahasia</td>
            <td style="text-align: right;">Modul MSDT · {{ $application->user->name }}</td>
        </tr>
    </table>
</div>
</body>
</html>
