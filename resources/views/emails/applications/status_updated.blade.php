@php
    $site = \App\Models\Company::first();
    $paletteKey = $site?->theme_palette ?? 'emerald';
    $paletteMap = [
        'emerald' => ['primary' => '#059669', 'soft' => '#ecfdf5', 'border' => '#a7f3d0', 'ink' => '#065f46'],
        'indigo'  => ['primary' => '#4f46e5', 'soft' => '#eef2ff', 'border' => '#c7d2fe', 'ink' => '#3730a3'],
        'ocean'   => ['primary' => '#0284c7', 'soft' => '#f0f9ff', 'border' => '#bae6fd', 'ink' => '#075985'],
        'violet'  => ['primary' => '#7c3aed', 'soft' => '#f5f3ff', 'border' => '#ddd6fe', 'ink' => '#5b21b6'],
        'amber'   => ['primary' => '#d97706', 'soft' => '#fffbeb', 'border' => '#fde68a', 'ink' => '#92400e'],
        'rose'    => ['primary' => '#e11d48', 'soft' => '#fff1f2', 'border' => '#fecdd3', 'ink' => '#9f1239'],
    ];
    $brand = $paletteMap[$paletteKey] ?? $paletteMap['emerald'];

    $jobTitle = $application->display_title ?? 'Posisi Pekerjaan';
    $companyName = $site?->company_name ?? $application->job?->company?->company_name ?? $application->job?->company?->name ?? config('app.name', 'Portal Rekrutmen');
    $status = $application->status;

    $statusMeta = match ($status) {
        'pending'          => ['label' => 'Lamaran Diterima Sistem', 'bg' => '#f4f4f5', 'color' => '#3f3f46', 'border' => '#d4d4d8'],
        'reviewed'         => ['label' => 'Dalam Tahap Evaluasi HRD', 'bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
        'shortlisted'      => ['label' => 'Lolos Seleksi Berkas', 'bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0'],
        'test_invited'     => ['label' => 'Undangan Tes Asesmen & Psikotes', 'bg' => $brand['soft'], 'color' => $brand['ink'], 'border' => $brand['border']],
        'test_in_progress' => ['label' => 'Sedang Pelaksanaan Tes', 'bg' => '#fffbeb', 'color' => '#b45309', 'border' => '#fde68a'],
        'test_completed'   => ['label' => 'Tes Asesmen Selesai', 'bg' => '#f0f9ff', 'color' => '#0369a1', 'border' => '#bae6fd'],
        'interview'        => ['label' => 'Undangan Wawancara Kerja', 'bg' => '#f5f3ff', 'color' => '#6d28d9', 'border' => '#ddd6fe'],
        'accepted'         => ['label' => 'Diterima Bekerja (Accepted)', 'bg' => '#ecfdf5', 'color' => '#065f46', 'border' => '#6ee7b7'],
        'rejected'         => ['label' => 'Belum Lolos Seleksi', 'bg' => '#fff1f2', 'color' => '#be123c', 'border' => '#fecdd3'],
        default            => ['label' => ucfirst((string) $status), 'bg' => '#f4f4f5', 'color' => '#3f3f46', 'border' => '#d4d4d8'],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemberitahuan Status Lamaran — {{ $companyName }}</title>
</head>
<body style="margin:0;padding:0;background-color:#fafaf9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#18181b;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fafaf9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;">
                    {{-- Accent Top Rule --}}
                    <tr>
                        <td style="height:4px;background-color:{{ $brand['primary'] }};font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    {{-- Editorial Header --}}
                    <tr>
                        <td style="padding:28px 32px 20px 32px;border-bottom:1px solid #f4f4f5;">
                            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $brand['primary'] }};">
                                Pembaruan Status Rekrutmen
                            </p>
                            <h1 style="margin:6px 0 0 0;font-size:20px;font-weight:700;color:#09090b;letter-spacing:-0.02em;">
                                {{ $companyName }}
                            </h1>
                        </td>
                    </tr>

                    {{-- Main Body --}}
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0 0 14px 0;font-size:14px;font-weight:600;color:#09090b;">
                                Kepada Yth. {{ $application->user->name }},
                            </p>
                            <p style="margin:0 0 22px 0;font-size:13.5px;line-height:1.65;color:#3f3f46;">
                                Sehubungan dengan proses penerimaan karyawan di <strong>{{ $companyName }}</strong>, berikut kami sampaikan pembaruan terbaru atas lamaran yang Anda ajukan:
                            </p>

                            {{-- Application Summary Table --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e4e4e7;border-radius:8px;border-collapse:separate;margin-bottom:22px;background-color:#fafafa;">
                                <tr>
                                    <td style="padding:11px 16px;font-size:12px;color:#71717a;border-bottom:1px solid #e4e4e7;width:40%;">Nomor Registrasi</td>
                                    <td style="padding:11px 16px;font-size:12.5px;font-weight:600;color:#18181b;border-bottom:1px solid #e4e4e7;font-family:monospace;">#APP-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:11px 16px;font-size:12px;color:#71717a;border-bottom:1px solid #e4e4e7;">Posisi Dilamar</td>
                                    <td style="padding:11px 16px;font-size:12.5px;font-weight:600;color:#18181b;border-bottom:1px solid #e4e4e7;">{{ $jobTitle }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:11px 16px;font-size:12px;color:#71717a;border-bottom:1px solid #e4e4e7;">Tanggal Pengajuan</td>
                                    <td style="padding:11px 16px;font-size:12.5px;color:#18181b;border-bottom:1px solid #e4e4e7;">{{ $application->created_at?->translatedFormat('d F Y, H:i') }} WIB</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px;font-size:12px;color:#71717a;">Status Saat Ini</td>
                                    <td style="padding:12px 16px;">
                                        <span style="display:inline-block;padding:4px 10px;border-radius:6px;font-size:11.5px;font-weight:600;background-color:{{ $statusMeta['bg'] }};color:{{ $statusMeta['color'] }};border:1px solid {{ $statusMeta['border'] }};">
                                            {{ $statusMeta['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            {{-- Stage Explanation --}}
                            <div style="padding:16px 18px;border:1px solid #e4e4e7;border-left:3px solid {{ $brand['primary'] }};border-radius:6px;background-color:#ffffff;margin-bottom:20px;">
                                @if($status === 'pending')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Tahap Penerimaan Dokumen</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Seluruh data profil, kuesioner pra-seleksi, dan berkas lamaran Anda telah tercatat di sistem kami dan sedang menunggu verifikasi awal oleh Tim HRD (estimasi 1–3 hari kerja).</p>
                                @elseif($status === 'reviewed')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Tahap Evaluasi Berkas &amp; Kualifikasi</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Curriculum Vitae (CV), kuesioner, dan pengalaman Anda sedang ditinjau oleh Tim Rekrutmen dan user terkait untuk menilai kesesuaian kualifikasi.</p>
                                @elseif($status === 'shortlisted')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Lolos Seleksi Kualifikasi Berkas</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Selamat! Kualifikasi Anda dinyatakan <strong>memenuhi syarat</strong> pada tahap seleksi berkas. Tim Rekrutmen akan segera mengirimkan jadwal asesmen atau wawancara berikutnya.</p>
                                @elseif($status === 'test_invited')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Undangan Tes Asesmen &amp; Psikotes Online</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Anda diundang mengikuti rangkaian psikotes online (Kraepelin, DISC, MSDT, dan PAPI Kostick). Siapkan komputer/laptop dengan koneksi internet stabil dan masuk ke akun portal Anda untuk memulai.</p>
                                @elseif($status === 'interview')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Undangan Wawancara Kerja</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Selamat! Anda lolos ke tahap Wawancara Kerja. Mohon perhatikan jadwal, lokasi, atau tautan rapat pada catatan Tim HRD di bawah ini.</p>
                                @elseif($status === 'accepted')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Selamat! Anda Diterima Bekerja</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Berdasarkan evaluasi menyeluruh dari rangkaian seleksi, Anda dinyatakan <strong>diterima bekerja</strong> untuk posisi <strong>{{ $jobTitle }}</strong> di <strong>{{ $companyName }}</strong>. Tim HRD akan segera menghubungi Anda terkait <em>Offering Letter</em> dan tahap <em>onboarding</em>.</p>
                                @elseif($status === 'rejected')
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Pemberitahuan Hasil Seleksi</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Terima kasih atas waktu dan partisipasi Anda dalam proses rekrutmen kami. Saat ini kami belum dapat melanjutkan lamaran Anda ke tahap berikutnya. Profil Anda tetap tersimpan untuk peluang karier lain yang sesuai di masa mendatang.</p>
                                @else
                                    <p style="margin:0 0 6px 0;font-size:13px;font-weight:700;color:#09090b;">Pembaruan Progres Seleksi</p>
                                    <p style="margin:0;font-size:13px;line-height:1.6;color:#52525b;">Status lamaran Anda telah diperbarui. Silakan masuk ke portal untuk melihat rincian terbaru.</p>
                                @endif
                            </div>

                            {{-- Optional HR Notes --}}
                            @if(!empty($notes))
                                <div style="padding:14px 16px;border:1px solid {{ $brand['border'] }};border-radius:6px;background-color:{{ $brand['soft'] }};margin-bottom:22px;">
                                    <p style="margin:0 0 6px 0;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:{{ $brand['ink'] }};">
                                        Catatan dari Tim HRD
                                    </p>
                                    <div style="white-space:pre-line;font-size:13px;line-height:1.6;color:#18181b;">{{ $notes }}</div>
                                </div>
                            @endif

                            {{-- CTA Button --}}
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px 0;">
                                <tr>
                                    <td style="border-radius:6px;background-color:{{ $brand['primary'] }};">
                                        <a href="{{ route('seeker.applications.show', $application->id) }}" style="display:inline-block;padding:11px 22px;font-size:13px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:6px;">
                                            Lihat Detail Lamaran di Portal &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Formal Closing --}}
                            <div style="margin-top:28px;padding-top:18px;border-top:1px solid #f4f4f5;font-size:13px;line-height:1.6;color:#52525b;">
                                <p style="margin:0 0 12px 0;">Atas perhatian dan kerja sama Anda, kami ucapkan terima kasih.</p>
                                <p style="margin:0;">Hormat kami,</p>
                                <p style="margin:4px 0 0 0;font-weight:700;color:#09090b;">Tim Rekrutmen &amp; HRD</p>
                                <p style="margin:2px 0 0 0;color:#71717a;">{{ $companyName }}</p>
                            </div>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:18px 32px;background-color:#fafafa;border-top:1px solid #e4e4e7;text-align:center;font-size:11.5px;color:#71717a;">
                            <p style="margin:0 0 4px 0;">&copy; {{ date('Y') }} <strong>{{ $companyName }}</strong>. Seluruh hak cipta dilindungi.</p>
                            <p style="margin:0;">Email ini dikirim otomatis oleh sistem rekrutmen. Mohon tidak membalas langsung email ini.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
