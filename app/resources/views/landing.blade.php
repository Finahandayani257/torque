@extends('layouts.public')
@section('title', 'TORQUE — Stok suku cadang bengkel, tercatat rapi')

@section('content')
<section class="hero">
    <div class="pub-wrap hero__grid">
        <div class="hero__copy">
            <p class="eyebrow mono">STOK BENGKEL</p>
            <h1 class="hero__title">Stok suku cadang, <span class="accent">tercatat rapi.</span></h1>
            <p class="hero__lead">Catat barang masuk dan keluar, dapatkan peringatan sebelum stok habis, dan tahu persis apa yang tersisa di rak.</p>
            <div class="hero__actions">
                @if (auth()->check())
                    <a class="btn btn--primary" href="{{ route('dashboard') }}">Buka dashboard →</a>
                @else
                    <a class="btn btn--primary" href="{{ route('register') }}">Daftar sekarang</a>
                    <a class="btn btn--ghost" href="{{ route('login') }}">Masuk</a>
                @endif
            </div>
        </div>

        <div class="hero__preview" aria-label="Contoh tampilan dashboard">
            <div class="mock">
                <span class="mock__shape" aria-hidden="true"></span>
                <div class="mock__chart">
                    <div class="mock__head">
                        <span class="mock__title">Pemasukan servis</span>
                        <span class="mono mock__sub">14 HARI</span>
                    </div>
                    <div class="mock__bars" aria-hidden="true">
                        <i style="height:42%"></i><i style="height:68%"></i><i style="height:90%"></i><i style="height:40%"></i><i style="height:76%"></i><i style="height:36%"></i><i style="height:26%"></i><i style="height:52%"></i><i style="height:60%"></i><i style="height:34%"></i><i style="height:80%"></i><i style="height:44%"></i><i style="height:34%"></i><i class="is-hi" style="height:70%"></i>
                    </div>
                </div>
                <div class="mock__list card">
                    <div class="row"><div class="row__main"><strong>Oli Mesin 10W-40 1L</strong><span class="mono muted">OLI-001 · min 12</span></div><div class="row__end"><span class="mono qty">3 <small>Botol</small></span><x-stock-badge status="low" /></div></div>
                    <div class="row"><div class="row__main"><strong>Cakram Rem Depan</strong><span class="mono muted">REM-003 · min 3</span></div><div class="row__end"><span class="mono qty">0 <small>Pcs</small></span><x-stock-badge status="out" /></div></div>
                    <div class="row"><div class="row__main"><strong>Busi NGK CPR9EA</strong><span class="mono muted">MSN-001 · min 15</span></div><div class="row__end"><span class="mono qty">40 <small>Pcs</small></span><x-stock-badge status="ok" /></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="feat">
    <div class="pub-wrap feat__grid">
        <article class="feat__item">
            <span class="feat__num">01</span>
            <h2 class="h3">Stok selalu bisa dilacak</h2>
            <p class="muted">Jumlah stok dihitung dari riwayat barang masuk dan keluar, bukan diketik manual. Setiap perubahan tercatat siapa, kapan, dan untuk apa.</p>
        </article>
        <article class="feat__item">
            <span class="feat__num">02</span>
            <h2 class="h3">Peringatan sebelum habis</h2>
            <p class="muted">Tentukan batas minimum tiap barang. Yang menipis atau habis langsung muncul di dashboard, jadi restok tidak telat.</p>
        </article>
        <article class="feat__item">
            <span class="feat__num">03</span>
            <h2 class="h3">Pemilik dan karyawan</h2>
            <p class="muted">Karyawan mencatat mutasi dan mencari barang. Pemilik mengelola barang, supplier, dan harga beli.</p>
        </article>
    </div>
</section>

<section class="cta">
    <div class="cta__inner">
        <h2 class="cta__title">Mulai catat stok bengkelmu.</h2>
        @if (auth()->check())
            <a class="btn btn--primary" href="{{ route('dashboard') }}">Buka dashboard →</a>
        @else
            <a class="btn btn--primary" href="{{ route('register') }}">Buat akun</a>
        @endif
    </div>
</section>
@endsection
