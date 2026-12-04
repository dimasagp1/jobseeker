<div class="header-wrap">
    <table>
        <tr>
            @if(!empty($logoBase64))
                <td style="width: 44px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $logoBase64 }}" style="max-height: 36px; max-width: 42px; object-fit: contain;">
                </td>
            @endif
            <td style="vertical-align: middle;">
                <p class="brand-title">{{ $siteSettings->pdf_header_title ?? ($siteSettings->company_name ?? 'HerbaTech') }}</p>
                <p class="brand-sub">{{ $reportSubtitle ?? ($siteSettings->pdf_header_subtitle ?? 'Laporan Evaluasi Psikometri Rekrutmen') }}</p>
            </td>
            <td style="width: 130px; text-align: right; vertical-align: middle;">
                <span class="pill-secret">Rahasia · HR Only</span>
                <div style="font-size: 8px; color: #71717a; margin-top: 3px;">Dicetak {{ now()->format('d M Y') }}</div>
            </td>
        </tr>
    </table>
</div>

<table class="meta-box">
    <tr>
        <td class="meta-label">Nama Kandidat</td>
        <td class="meta-val">{{ $application->user->name }}</td>
        <td class="meta-label">{{ $application->isInternalAssessment() ? 'Sesi Asesmen' : 'Posisi Dilamar' }}</td>
        <td class="meta-val">{{ $application->display_title ?? '-' }}</td>
    </tr>
    <tr>
        <td class="meta-label">Email</td>
        <td class="meta-val">{{ $application->user->email }}</td>
        <td class="meta-label">{{ $metaRightLabel ?? 'Tanggal Tes' }}</td>
        <td class="meta-val">{{ $metaRightValue ?? now()->format('d M Y') }}</td>
    </tr>
</table>
