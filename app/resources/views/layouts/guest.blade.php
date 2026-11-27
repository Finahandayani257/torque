<body class="guest">
<div class="auth">
    <aside class="auth__brand" aria-label="TORQUE">
        <a class="brand" href="{{ route('home') }}">
            <svg width="28" height="28" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#e4b85f" stroke-width="1.8" stroke-linejoin="round"/></svg>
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
