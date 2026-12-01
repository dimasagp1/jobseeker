<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Lengkap Asesmen Psikotes - {{ $application->user->name }}</title>
    @include('pdf.psychological._styles')
</head>
<body>
@php
    $kra  = \App\Services\PsychologicalReportFormatter::formatKraepelin($kraepelinTest, $application);
    $disc = \App\Services\PsychologicalReportFormatter::formatDisc($discResult, $application);
    $msdt = \App\Services\PsychologicalReportFormatter::formatMsdt($msdtResult, $application);
    $papi = \App\Services\PsychologicalReportFormatter::formatPapi($papiResult, $application);
    $doneCount = collect([$kra, $disc, $msdt, $papi])->filter()->count();
@endphp

@include('pdf.psychological._header', [
    'reportSubtitle' => 'Laporan Komprehensif 4 Modul Asesmen Psikotes',
    'metaRightLabel' => 'Kelengkapan',
    'metaRightValue' => $doneCount . ' / 4 Modul Selesai',
])

{{-- RINGKASAN KELENGKAPAN --}}
<table class="kpi-grid">
    <tr>
        <td class="kpi-card" style="width: 25%;">
            <div class="kpi-code">1. Kraepelin</div>
            <div class="kpi-name">{{ $kra ? $kra['verdict']['label'] : 'Belum Selesai' }}</div>
            <span class="badge {{ $kra ? 'badge-' . $kra['verdict']['tone'] : 'badge-brand' }}">{{ $kra ? 'Akurasi ' . $kra['accuracy'] . '%' : 'Menunggu' }}</span>
        </td>
        <td class="kpi-card" style="width: 25%;">
            <div class="kpi-code">2. DISC</div>
            <div class="kpi-name">{{ $disc ? $disc['title'] : 'Belum Selesai' }}</div>
            <span class="badge badge-brand">{{ $disc ? 'Tipe ' . $disc['combo'] : 'Menunggu' }}</span>
        </td>
        <td class="kpi-card" style="width: 25%;">
            <div class="kpi-code">3. MSDT</div>
            <div class="kpi-name">{{ $msdt ? $msdt['style'] : 'Belum Selesai' }}</div>
            <span class="badge {{ $msdt ? 'badge-' . $msdt['tone'] : 'badge-brand' }}">{{ $msdt ? 'E: ' . $msdt['e'] . '/4.0' : 'Menunggu' }}</span>
        </td>
        <td class="kpi-card" style="width: 25%;">
            <div class="kpi-code">4. PAPI Kostick</div>
            <div class="kpi-name">{{ $papi ? '20 Dimensi Terukur' : 'Belum Selesai' }}</div>
            <span class="badge {{ $papi ? 'badge-good' : 'badge-brand' }}">{{ $papi ? 'Selesai' : 'Menunggu' }}</span>
        </td>
    </tr>
</table>

{{-- 1. KRAEPELIN --}}
@if($kra)
    <div class="sec-head">1. Hasil Tes Kraepelin (Kecepatan, Ketelitian, Stabilitas & Stamina)</div>
    <div class="callout callout-{{ $kra['verdict']['tone'] }} avoid-break">
        <strong>{{ $kra['verdict']['label'] }}</strong> — {{ $kra['summary'] }}
    </div>
    <table class="kpi-grid avoid-break">
        <tr>
            @foreach($kra['metrics'] as $m)
                <td class="kpi-card" style="width: 25%;">
                    <div class="kpi-code">{{ $m['code'] }}</div>
                    <div class="kpi-name">{{ $m['name'] }}</div>
                    <div class="kpi-val" style="font-size: 11px;">{{ $m['value'] }}</div>
                    <div class="bar-track"><div class="bar-fill bar-{{ $m['tone'] }}" style="width: {{ $m['pct'] }}%;"></div></div>
                    <div style="font-size: 8px; margin-top: 3px;" class="muted">{{ $m['label'] }}</div>
                </td>
            @endforeach
        </tr>
    </table>
@endif

{{-- 2. DISC --}}
@if($disc)
    <div class="sec-head">2. Profil Perilaku DISC — {{ $disc['title'] }} ({{ $disc['combo'] }})</div>
    <div class="callout callout-accent avoid-break">
        <div>{{ $disc['description'] }}</div>
        <div style="margin-top: 4px; font-size: 8.8px;"><strong>Gaya Kerja:</strong> {{ $disc['work_style'] }} · <strong>Komunikasi:</strong> {{ $disc['communication'] }}</div>
    </div>
    <table class="kpi-grid avoid-break">
        <tr>
            @foreach($disc['factors'] as $f)
                <td class="kpi-card" style="width: 25%; border-top: 3px solid {{ $f['color'] }};">
                    <div class="kpi-code">{{ $f['code'] }} · {{ $f['name'] }}</div>
                    <div class="kpi-val" style="color: {{ $f['color'] }};">{{ $f['score'] }}</div>
                    <div class="bar-track"><div class="bar-fill" style="width: {{ $f['pct'] }}%; background: {{ $f['color'] }};"></div></div>
                </td>
            @endforeach
        </tr>
    </table>
@endif

{{-- 3. MSDT --}}
@if($msdt)
    <div class="sec-head">3. Gaya Kepemimpinan MSDT — {{ $msdt['title'] }}</div>
    <div class="callout callout-{{ $msdt['tone'] }} avoid-break">
        <div>{{ $msdt['description'] }}</div>
        <div style="margin-top: 4px; font-size: 8.8px;"><strong>Rekomendasi:</strong> {{ $msdt['recommendation'] }}</div>
    </div>
    <table class="kpi-grid avoid-break">
        <tr>
            @foreach($msdt['dimensions'] as $d)
                <td class="kpi-card" style="width: 33.3%;">
                    <div class="kpi-code">{{ $d['code'] }} · {{ $d['label'] }}</div>
                    <div class="kpi-val" style="font-size: 12px;">{{ $d['score'] }} / 4.0 <span class="badge badge-brand">{{ $d['level'] }}</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width: {{ $d['pct'] }}%;"></div></div>
                </td>
            @endforeach
        </tr>
    </table>
@endif

{{-- 4. PAPI KOSTICK (New Page for clean A4 layout) --}}
@if($papi)
    <div class="page-break"></div>
    <div class="sec-head" style="margin-top: 0;">4. Profil 20 Dimensi PAPI Kostick</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%; text-align: center;">Kode</th>
                <th style="width: 15%;">Klaster</th>
                <th style="width: 25%;">Dimensi</th>
                <th style="width: 27%;">Deskripsi Aspek</th>
                <th style="width: 16%;">Visual</th>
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
                    <td><div class="bar-track"><div class="bar-fill bar-{{ $item['tone'] }}" style="width: {{ $item['pct'] }}%;"></div></div></td>
                    <td style="text-align: center;"><span class="badge badge-{{ $item['tone'] }}">{{ $item['score'] }}/9</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

{{-- EVALUATOR SIGN-OFF --}}
<table class="avoid-break" style="margin-top: 16px; border: 1px solid #e4e4e7;">
    <tr>
        <td style="padding: 10px 12px; width: 65%; vertical-align: top; border-right: 1px solid #e4e4e7;">
            <div style="font-size: 8.5px; font-weight: bold; text-transform: uppercase; color: #71717a;">Catatan Evaluator HR</div>
            <div style="font-size: 9px; margin-top: 5px; min-height: 36px; color: #3f3f46;">
                {{ $application->notes ?: '....................................................................................................' }}
            </div>
        </td>
        <td style="padding: 10px 12px; width: 35%; text-align: center; vertical-align: bottom;">
            <div style="font-size: 8.5px; color: #71717a; margin-bottom: 34px;">Disetujui Oleh,</div>
            <div style="border-top: 1px solid #a1a1aa; padding-top: 3px; font-size: 8.5px; font-weight: bold;">HR Recruitment · {{ $siteSettings->company_name ?? 'HerbaTech' }}</div>
        </td>
    </tr>
</table>

<div class="footer">
    <table>
        <tr>
            <td>{{ $siteSettings->company_name ?? 'HerbaTech' }} · Dokumen Rahasia Rekrutmen</td>
            <td style="text-align: right;">Laporan Gabungan 4 Psikotes · {{ $application->user->name }}</td>
        </tr>
    </table>
</div>
</body>
</html>
