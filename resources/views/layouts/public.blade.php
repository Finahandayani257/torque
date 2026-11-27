<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.theme-init')
    <meta name="theme-color" content="#0e0e0f">
    <title>@yield('title', 'TORQUE — Stok Bengkel')</title>
    <meta name="description" content="TORQUE membantu bengkel mencatat stok suku cadang, barang masuk dan keluar, serta memberi peringatan sebelum stok habis.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pub">
<a class="skip-link" href="#main">Lewati ke konten</a>

<div class="pub-frame"><div class="pub-panel">
<header class="pub-nav">
    <div class="pub-wrap pub-nav__inner">
        <a class="brand" href="{{ route('home') }}">
            <svg width="26" height="26" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#8c1a2d" stroke-width="1.8" stroke-linejoin="round"/></svg>
            <span><span class="brand__name">TORQUE</span><span class="brand__sub mono">STOK BENGKEL</span></span>
        </a>
        <nav class="pub-nav__links" aria-label="Akun">
            @include('partials.theme-toggle')
            @if (auth()->check())
                <a class="btn btn--primary btn--small" href="{{ route('dashboard') }}">Buka dashboard</a>
            @else
                <a class="btn btn--ghost btn--small" href="{{ route('login') }}">Masuk</a>
                <a class="btn btn--primary btn--small" href="{{ route('register') }}">Daftar</a>
            @endif
        </nav>
    </div>
</header>

<main id="main">@yield('content')</main>

<footer class="pub-foot">
    <div class="pub-wrap pub-foot__inner">
        <span class="brand__name">TORQUE</span>
        <span class="mono muted">© {{ date('Y') }} · Pencatatan stok untuk bengkel</span>
    </div>
</footer>
</div></div>
</body>
</html>
