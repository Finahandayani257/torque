<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.theme-init')
    <meta name="theme-color" content="#100504">
    <title>@yield('title', 'Masuk') — TORQUE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest">
@include('partials.theme-toggle', ['toggleClass' => 'theme-toggle--corner'])
<div class="auth">
    <aside class="auth__brand" aria-label="TORQUE">
        <a class="brand" href="{{ route('home') }}">
            <svg width="28" height="28" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#ff8f78" stroke-width="1.8" stroke-linejoin="round"/></svg>
            <span><span class="brand__name">TORQUE</span><span class="brand__sub mono">STOK BENGKEL</span></span>
        </a>
        <span class="auth__shape auth__shape--a" aria-hidden="true"></span>
        <span class="auth__shape auth__shape--b" aria-hidden="true"></span>
        <div class="auth__copy">
            <h2 class="auth__title">Stok rapi,<br>bengkel jalan.</h2>
            <p class="auth__text">Catat barang masuk dan keluar, pantau stok yang menipis, dan simpan riwayat servis di satu tempat.</p>
        </div>
    </aside>
    <main class="auth__form">@yield('content')</main>
</div>
</body>
</html>
