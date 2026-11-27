<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.theme-init')
    <meta name="theme-color" content="#100504">
    <title>@yield('title', 'Dashboard') — TORQUE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php $owner = \App\Support\Access::owner(); @endphp
<a class="skip-link" href="#main">Lewati ke konten</a>

<div class="app">
    <aside class="side" id="menu" data-side>
        <a class="brand" href="{{ route('dashboard') }}">
            <svg width="26" height="26" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#ff8f78" stroke-width="1.8" stroke-linejoin="round"/></svg>
            <span><span class="brand__name">TORQUE</span><span class="brand__sub mono">STOK BENGKEL</span></span>
        </a>

        <nav class="menu" aria-label="Menu utama">
            <a href="{{ route('dashboard') }}" @class(['is-active' => request()->routeIs('dashboard')])>Dashboard</a>
            <a href="{{ route('services.index') }}" @class(['is-active' => request()->routeIs('services.*')])>Servis</a>
            <a href="{{ route('items.index') }}" @class(['is-active' => request()->routeIs('items.*')])>Barang</a>
            <a href="{{ route('movements.index') }}" @class(['is-active' => request()->routeIs('movements.*')])>Mutasi Stok</a>
            <a href="{{ route('shopping.index') }}" @class(['is-active' => request()->routeIs('shopping.*')])>Daftar Belanja</a>
            <a href="{{ route('suppliers.index') }}" @class(['is-active' => request()->routeIs('suppliers.*')])>Supplier</a>
            <a href="{{ route('profile.edit') }}" @class(['is-active' => request()->routeIs('profile.*')])>Profil</a>
            @if ($owner)
                <span class="menu__label mono">PEMILIK</span>
                <a href="{{ route('reports.index') }}" @class(['is-active' => request()->routeIs('reports.*')])>Laporan</a>
                <a href="{{ route('stocktake.index') }}" @class(['is-active' => request()->routeIs('stocktake.*')])>Stok Opname</a>
                <a href="{{ route('users.index') }}" @class(['is-active' => request()->routeIs('users.*')])>Pengguna</a>
            @endif
        </nav>

        <div class="side__foot">
            <a class="btn btn--primary btn--block" href="{{ route('services.create') }}">+ Servis Baru</a>
            <div class="user">
                <a class="user__meta" href="{{ route('profile.edit') }}" title="Profil dan kata sandi">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span class="mono muted">{{ $owner ? 'PEMILIK' : 'KARYAWAN' }}</span>
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn--ghost btn--small" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="main">
        <div class="panel-head">
            <form class="panel-search" method="get" action="{{ route('items.index') }}" role="search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <label class="sr-only" for="panel-q">Cari barang</label>
                <input id="panel-q" type="search" name="q" placeholder="Cari barang…" autocomplete="off">
            </form>
            <div class="panel-tools">
                @include('partials.theme-toggle')
                <a class="panel-user" href="{{ route('profile.edit') }}" title="Profil dan kata sandi">
                    <span>{{ auth()->user()->name }}</span>
                    <span class="panel-user__dot" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                </a>
            </div>
        </div>

        <header class="topbar">
            <button class="burger" type="button" aria-expanded="false" aria-controls="menu" data-burger>
                <span class="sr-only">Buka menu</span><span class="burger__bars" aria-hidden="true"></span>
            </button>
            <span class="topbar__brand">TORQUE</span>
            @include('partials.theme-toggle')
            <a class="btn btn--primary btn--small" href="{{ route('services.create') }}">+ Servis</a>
        </header>

        <main id="main" class="content">
            @if (session('success'))
                <div class="flash flash--ok" role="status" data-flash>{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash flash--err" role="alert">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
