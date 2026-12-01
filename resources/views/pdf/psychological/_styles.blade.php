@php
    $paletteHex = match($siteSettings->theme_palette ?? 'emerald') {
        'indigo' => '#3730a3',
        'ocean'  => '#0369a1',
        'violet' => '#6d28d9',
        'amber'  => '#b45309',
        'rose'   => '#be123c',
        default  => '#047857',
    };
@endphp
<style>
    @page { margin: 14mm 15mm 16mm 15mm; }
    body {
        font-family: 'Helvetica', Arial, sans-serif;
        color: #18181b;
        font-size: 10px;
        line-height: 1.45;
        margin: 0;
        padding: 0;
        background: #ffffff;
    }
    table { width: 100%; border-collapse: collapse; }
    .header-wrap { border-bottom: 2px solid {{ $paletteHex }}; padding-bottom: 10px; margin-bottom: 14px; }
    .brand-title { font-size: 16px; font-weight: bold; color: #09090b; margin: 0; letter-spacing: -0.3px; }
    .brand-sub { font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: #52525b; margin: 2px 0 0 0; }
    .pill-secret { display: inline-block; font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; padding: 3px 7px; border-radius: 3px; }

    .meta-box { border: 1px solid #e4e4e7; background: #fafafa; margin-bottom: 14px; }
    .meta-box td { padding: 5px 10px; font-size: 9.5px; border-bottom: 1px solid #f4f4f5; }
    .meta-label { color: #71717a; width: 17%; font-weight: bold; }
    .meta-val { color: #18181b; width: 33%; font-weight: bold; }

    .sec-head {
        font-size: 10px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #18181b;
        border-left: 3px solid {{ $paletteHex }};
        background: #f4f4f5;
        padding: 5px 9px;
        margin: 14px 0 9px 0;
    }

    .callout { border: 1px solid #e4e4e7; background: #fafafa; padding: 10px 12px; margin-bottom: 11px; border-radius: 4px; }
    .callout-accent { border-left: 4px solid {{ $paletteHex }}; background: #f8fafc; }
    .callout-good { border-left: 4px solid #059669; background: #ecfdf5; border-color: #a7f3d0; }
    .callout-mid  { border-left: 4px solid #d97706; background: #fffbeb; border-color: #fde68a; }
    .callout-low  { border-left: 4px solid #dc2626; background: #fef2f2; border-color: #fecaca; }

    .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 6px 6px; margin: -6px -6px 8px -6px; }
    .kpi-card { border: 1px solid #e4e4e7; background: #ffffff; padding: 8px 10px; border-radius: 4px; vertical-align: top; }
    .kpi-code { font-size: 8px; font-weight: bold; color: #71717a; text-transform: uppercase; letter-spacing: 0.6px; }
    .kpi-name { font-size: 9.5px; font-weight: bold; color: #18181b; margin: 1px 0 3px 0; }
    .kpi-val  { font-size: 13px; font-weight: bold; color: #09090b; margin-bottom: 4px; }
    .kpi-desc { font-size: 8.5px; color: #52525b; margin-top: 4px; }

    .bar-track { width: 100%; height: 6px; background: #e4e4e7; border-radius: 3px; overflow: hidden; }
    .bar-fill { height: 6px; border-radius: 3px; background: {{ $paletteHex }}; }
    .bar-good { background: #059669; }
    .bar-mid  { background: #d97706; }
    .bar-low  { background: #dc2626; }

    .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 8px; font-weight: bold; }
    .badge-good { background: #dcfce7; color: #166534; }
    .badge-mid  { background: #fef3c7; color: #92400e; }
    .badge-low  { background: #fee2e2; color: #991b1b; }
    .badge-brand { background: #f4f4f5; color: {{ $paletteHex }}; border: 1px solid #e4e4e7; }

    .data-table { width: 100%; border: 1px solid #e4e4e7; margin-bottom: 10px; }
    .data-table th { background: #18181b; color: #ffffff; font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.5px; padding: 5px 7px; text-align: left; }
    .data-table td { padding: 4.5px 7px; font-size: 8.8px; border-bottom: 1px solid #e4e4e7; vertical-align: middle; }
    .data-table tr:nth-child(even) td { background: #fafafa; }

    .phase-table { width: 100%; border: 1px solid #e4e4e7; background: #fafafa; padding: 8px; }
    .phase-table td { text-align: center; vertical-align: bottom; padding: 4px 6px; }
    .phase-bar { width: 22px; margin: 0 auto; background: {{ $paletteHex }}; border-radius: 2px 2px 0 0; }

    .page-break { page-break-before: always; }
    .avoid-break { page-break-inside: avoid; }
    .muted { color: #71717a; }
    .footer {
        position: fixed;
        bottom: -9mm;
        left: 0;
        right: 0;
        border-top: 1px solid #e4e4e7;
        padding-top: 5px;
        font-size: 8px;
        color: #71717a;
    }
</style>
