<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#238a5b">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <script>
        (function () {
            try {
                if (localStorage.getItem('sampahkita-theme') === 'dark') {
                    document.documentElement.classList.add('theme-dark');
                }
            } catch (_) {}
        })();
    </script>
    <title>@yield('title', 'SampahKita') · SampahKita</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Logo Sampah Kita No BG.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema warna" aria-pressed="false" onclick="toggleSampahKitaTheme()">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9 8 8 0 0 1-9-9Z" /></svg>
    </button>
    @yield('body')
</body>
</html>
