<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      data-theme="{{ $siteSettings?->default_theme_mode ?? 'light' }}"
      data-palette="{{ $siteSettings?->theme_palette ?? 'emerald' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ $siteSettings?->company_name ?? config('app.name', 'HerbaTech Job Portal') }}</title>

    @if(isset($siteSettings) && $siteSettings->favicon)
        <link rel="icon" href="{{ asset('storage/' . $siteSettings->favicon) }}" type="image/x-icon" />
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon" />
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|inter:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Anti-FOUC Theme & Color Palette Loader --}}
    <script>
        (function () {
            try {
                var globalMode = @json($siteSettings?->default_theme_mode ?? 'light');
                var globalPalette = @json($siteSettings?->theme_palette ?? 'emerald');
                var localMode = localStorage.getItem('jobportal.theme.mode');
                var localPalette = localStorage.getItem('jobportal.theme.palette');

                var effectiveMode = (localMode === 'dark' || localMode === 'light') ? localMode : globalMode;
                var allowedPalettes = ['emerald', 'indigo', 'ocean', 'violet', 'amber', 'rose'];
                var effectivePalette = allowedPalettes.indexOf(localPalette) !== -1 ? localPalette : globalPalette;

                document.documentElement.setAttribute('data-theme', effectiveMode);
                document.documentElement.setAttribute('data-palette', effectivePalette);
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/vue.css', 'resources/js/inertia.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
