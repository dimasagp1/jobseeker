@php
    $site = null;
    try {
        $site = \App\Models\Company::first();
    } catch (\Throwable $e) {
        $site = null;
    }
    $defaultMode = $site?->default_theme_mode ?? 'light';
    $defaultPalette = $site?->theme_palette ?? 'emerald';
    $companyName = $site?->company_name ?? config('app.name', 'Job Portal');
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $defaultMode }}" data-palette="{{ $defaultPalette }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') — @yield('title') | {{ $companyName }}</title>
    <script>
        (function () {
            var mode = @json($defaultMode);
            var palette = @json($defaultPalette);
            try {
                var m = localStorage.getItem('jobportal.theme.mode');
                var p = localStorage.getItem('jobportal.theme.palette');
                if (m === 'light' || m === 'dark') mode = m;
                if (['emerald','indigo','ocean','violet','amber','rose'].indexOf(p) !== -1) palette = p;
            } catch (e) {}
            document.documentElement.setAttribute('data-theme', mode);
            document.documentElement.setAttribute('data-palette', palette);
        })();
    </script>
    <style>
        :root, [data-palette="emerald"] { --brand: #059669; --brand-hover: #047857; }
        [data-palette="indigo"] { --brand: #4f46e5; --brand-hover: #4338ca; }
        [data-palette="ocean"]  { --brand: #0284c7; --brand-hover: #0369a1; }
        [data-palette="violet"] { --brand: #7c3aed; --brand-hover: #6d28d9; }
        [data-palette="amber"]  { --brand: #d97706; --brand-hover: #b45309; }
        [data-palette="rose"]   { --brand: #e11d48; --brand-hover: #be123c; }

        :root {
            --bg: #fafaf9;
            --card: #ffffff;
            --border: #e4e4e7;
            --ink: #09090b;
            --muted: #71717a;
            --btn-sec-bg: #ffffff;
            --btn-sec-hover: #f4f4f5;
        }
        [data-theme="dark"] {
            --bg: #09090b;
            --card: #111114;
            --border: #27272a;
            --ink: #fafafa;
            --muted: #a1a1aa;
            --btn-sec-bg: #18181b;
            --btn-sec-hover: #27272a;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 28px;
        }
        .code {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            font-weight: 700;
            color: var(--brand);
            border: 1px solid var(--border);
            padding: 3px 8px;
            border-radius: 6px;
        }
        h1 {
            margin: 14px 0 8px;
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        p {
            margin: 0;
            font-size: 13px;
            line-height: 1.6;
            color: var(--muted);
        }
        .actions {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            padding: 0 16px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary {
            background: var(--brand);
            color: #ffffff;
        }
        .btn-primary:hover { background: var(--brand-hover); }
        .btn-secondary {
            background: var(--btn-sec-bg);
            color: var(--ink);
            border-color: var(--border);
        }
        .btn-secondary:hover { background: var(--btn-sec-hover); }
        .foot {
            margin-top: 18px;
            font-size: 11px;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <main class="card">
        <span class="code">HTTP @yield('code')</span>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke Beranda</a>
            <button type="button" onclick="history.back()" class="btn btn-secondary">Halaman Sebelumnya</button>
        </div>
        <div class="foot">{{ $companyName }}</div>
    </main>
</body>
</html>
