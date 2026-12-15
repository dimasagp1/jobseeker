@php
    $companyName = $site?->company_name ?? config('app.name', 'Portal Rekrutmen');
    $paletteKey = $site?->theme_palette ?? 'emerald';
    $paletteMap = [
        'emerald' => '#059669',
        'indigo'  => '#4f46e5',
        'ocean'   => '#0284c7',
        'violet'  => '#7c3aed',
        'amber'   => '#d97706',
        'rose'    => '#e11d48',
    ];
    $primary = $paletteMap[$paletteKey] ?? '#059669';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uji Koneksi Email — {{ $companyName }}</title>
</head>
<body style="margin:0;padding:0;background-color:#fafaf9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#18181b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fafaf9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="height:4px;background-color:{{ $primary }};font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="padding:26px 30px;">
                            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $primary }};">
                                Uji Koneksi SMTP
                            </p>
                            <h1 style="margin:6px 0 14px 0;font-size:19px;font-weight:700;color:#09090b;">
                                Pengaturan Email {{ $companyName }} Aktif
                            </h1>
                            <p style="margin:0 0 18px 0;font-size:13.5px;line-height:1.65;color:#3f3f46;">
                                Email ini dikirim dari halaman <strong>Pengaturan Email Admin</strong> untuk memastikan akun email pengirim dan App Password / SMTP telah terhubung dengan benar.
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e4e4e7;border-radius:8px;background-color:#fafafa;margin-bottom:18px;">
                                <tr>
                                    <td style="padding:10px 14px;font-size:12px;color:#71717a;border-bottom:1px solid #e4e4e7;width:40%;">Mailer Aktif</td>
                                    <td style="padding:10px 14px;font-size:12.5px;font-weight:600;color:#18181b;border-bottom:1px solid #e4e4e7;">{{ strtoupper($mailerUsed) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px;font-size:12px;color:#71717a;border-bottom:1px solid #e4e4e7;">Email Pengirim</td>
                                    <td style="padding:10px 14px;font-size:12.5px;font-weight:600;color:#18181b;border-bottom:1px solid #e4e4e7;">{{ $senderEmail }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px;font-size:12px;color:#71717a;">Waktu Kirim</td>
                                    <td style="padding:10px 14px;font-size:12.5px;color:#18181b;">{{ now()->translatedFormat('d F Y, H:i:s') }} WIB</td>
                                </tr>
                            </table>
                            <p style="margin:0;font-size:12px;color:#71717a;">
                                Jika Anda menerima email ini, berarti sistem siap mengirim notifikasi otomatis ke pelamar dan pengguna.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
