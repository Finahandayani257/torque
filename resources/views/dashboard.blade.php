@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header title="Dashboard" :subtitle="now()->locale('id')->translatedFormat('l, j F Y')">
    <a class="btn btn--ghost" href="{{ route('items.index', ['status' => 'low']) }}">Lihat stok menipis</a>
    @if ($owner)<a class="btn btn--primary" href="{{ route('reports.index') }}">Buka laporan</a>@endif
</x-page-header>

<section class="stats" aria-label="Ringkasan">
    <div class="stat"><span class="stat__label mono">TOTAL BARANG</span><span class="stat__value">{{ $stats['items'] }}</span></div>
    <div class="stat {{ $stats['low'] ? 'stat--warn' : '' }}"><span class="stat__label mono">STOK MENIPIS</span><span class="stat__value">{{ $stats['low'] }}</span><span class="stat__hint muted">termasuk {{ $stats['out'] }} habis</span></div>
    <div class="stat"><span class="stat__label mono">SERVIS HARI INI</span><span class="stat__value">{{ $stats['services_today'] }}</span><span class="stat__hint"><a class="link mono" href="{{ route('services.create') }}">+ SERVIS BARU</a></span></div>
    <div class="stat"><span class="stat__label mono">DALAM ANTRIAN</span><span class="stat__value">{{ $stats['queue'] }}</span><span class="stat__hint"><a class="link mono" href="{{ route('services.index', ['status' => 'open']) }}">LIHAT ANTRIAN</a></span></div>
    @if ($owner)
        <div class="stat {{ $stats['unpaid_count'] ? 'stat--warn' : '' }}"><span class="stat__label mono">BELUM LUNAS</span><span class="stat__value stat__value--sm">{{ \App\Support\Access::rupiah($stats['unpaid_due']) }}</span><span class="stat__hint"><a class="link mono" href="{{ route('services.index', ['payment' => 'unpaid']) }}">{{ $stats['unpaid_count'] }} SERVIS</a></span></div>
        <div class="stat"><span class="stat__label mono">NILAI PERSEDIAAN</span><span class="stat__value stat__value--sm">{{ \App\Support\Access::rupiah($stats['value']) }}</span><span class="stat__hint muted">harga beli × stok</span></div>
    @endif
</section>

@php
    $short = fn (int $n) => $n >= 1000000
        ? rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',').' jt'
        : ($n >= 1000 ? round($n / 1000).' rb' : (string) $n);
@endphp
<section class="card chart-card" aria-labelledby="chart-title">
    <div class="card__head">
        <h2 id="chart-title" class="h3">Pemasukan servis</h2>
        <nav class="tabs" aria-label="Periode grafik">
            <a href="{{ route('dashboard') }}" class="tabs__item {{ $period === '14-hari' ? 'is-active' : '' }}" @if ($period === '14-hari') aria-current="true" @endif>14 hari</a>
            <a href="{{ route('dashboard', ['periode' => 'bulan-lalu']) }}" class="tabs__item {{ $period === 'bulan-lalu' ? 'is-active' : '' }}" @if ($period === 'bulan-lalu') aria-current="true" @endif>Bulan lalu</a>
            <a href="{{ route('dashboard', ['periode' => 'tahun-lalu']) }}" class="tabs__item {{ $period === 'tahun-lalu' ? 'is-active' : '' }}" @if ($period === 'tahun-lalu') aria-current="true" @endif>Tahun lalu</a>
        </nav>
    </div>
    <div class="chart-meta">
        <p class="muted small-note">{{ $title }} · {{ $chartCount }} servis selesai · total <strong>{{ \App\Support\Access::rupiah($chartTotal) }}</strong></p>
        <div class="chart-legend muted">
            <span><i class="chart-legend__dot chart-legend__dot--today"></i>{{ $period === '14-hari' ? 'Hari ini' : 'Tertinggi' }}</span>
            <span><i class="chart-legend__dot"></i>{{ $period === 'tahun-lalu' ? 'Bulan lain' : 'Hari lain' }}</span>
        </div>
    </div>
    <div class="chart" role="img" aria-label="Grafik batang pemasukan servis: {{ $title }}">
        <div class="chart__axis mono muted" aria-hidden="true">
            <span>{{ $short($chartMax) }}</span><span>{{ $short((int) round($chartMax * 2 / 3)) }}</span><span>{{ $short((int) round($chartMax / 3)) }}</span><span>0</span>
        </div>
        <div class="chart__plot" style="--cols: {{ $chartCols }}; --gap: {{ $chartCols > 20 ? 3 : 8 }}px">
            @foreach ($chart as $d)
                <div class="chart__col">
                    <span class="chart__bar {{ $d['today'] ? 'chart__bar--today' : '' }}" style="height: {{ max(2, round($d['total'] / $chartMax * 100)) }}%">
                        <span class="chart__tip {{ $d['today'] ? 'is-on' : '' }}">
                            <strong>{{ \App\Support\Access::rupiah($d['total']) }}</strong>
                            <small>{{ $d['full'] }} · {{ $d['count'] }} servis</small>
                        </span>
                    </span>
                    <span class="chart__label mono muted">{{ $d['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<div class="split split--wide-left split--even">
    <section class="card" aria-labelledby="svc-title">
        <div class="card__head">
            <h2 id="svc-title" class="h3">Servis terbaru</h2>
            <a class="link mono" href="{{ route('services.index') }}">LIHAT SEMUA →</a>
        </div>
        @forelse ($recentServices as $s)
            <a class="row svc-row" href="{{ route('services.show', $s) }}">
                <span class="svc-row__dot" aria-hidden="true">{{ mb_strtoupper(mb_substr($s->customer_name, 0, 1)) }}</span>
                <div class="row__main">
                    <strong>{{ $s->customer_name }}</strong>
                    <span class="mono muted">{{ $s->plate }}{{ $s->vehicle ? ' · '.$s->vehicle : '' }}</span>
                </div>
                <div class="row__end">
                    <x-service-status :service="$s" />
                    <span class="mono qty">{{ \App\Support\Access::rupiah($s->total) }}</span>
                    <span class="mono muted svc-row__time">{{ $s->created_at->format('d M, H:i') }}</span>
                </div>
            </a>
        @empty
            <p class="empty-note muted">Belum ada servis. <a class="link" href="{{ route('services.create') }}">Catat yang pertama →</a></p>
        @endforelse
    </section>

    <aside class="promo" aria-label="Stok menipis">
        <span class="promo__shape promo__shape--a" aria-hidden="true"></span>
        <span class="promo__shape promo__shape--b" aria-hidden="true"></span>
        <p class="promo__num">{{ $stats['low'] }}</p>
        <h2 class="promo__title">Barang perlu direstok</h2>
        <p class="promo__text">{{ $stats['out'] }} di antaranya sudah habis. Lihat daftar belanja per supplier dan hubungi mereka langsung.</p>
        <a class="btn btn--primary" href="{{ route('shopping.index') }}">Buka daftar belanja</a>
    </aside>
</div>

<div class="split split--even">
    <section class="card" aria-labelledby="low-title">
        <div class="card__head">
            <h2 id="low-title" class="h3">Perlu direstok</h2>
            <a class="link mono" href="{{ route('items.index', ['status' => 'low', 'sort' => 'stock_asc']) }}">LIHAT SEMUA →</a>
        </div>
        @forelse ($lowItems as $item)
            <a class="row row--stock" href="{{ route('items.show', $item) }}">
                <div class="row__main">
                    <strong>{{ $item->name }}</strong>
                    <span class="mono muted">{{ $item->sku }} · min {{ $item->min_stock }}</span>
                </div>
                <div class="row__end">
                    <span class="mono qty">{{ $item->stock_qty }} <small>{{ $item->unit }}</small></span>
                    <x-stock-badge :status="$item->stock_status" />
                </div>
            </a>
        @empty
            <p class="empty-note muted">Semua stok aman.</p>
        @endforelse
        @if ($lowItems->isNotEmpty() && $lowItems->count() < 6)
            <p class="card__rest muted">Barang lainnya stoknya aman.</p>
        @endif
    </section>

    <section class="card" aria-labelledby="recent-title">
        <div class="card__head">
            <h2 id="recent-title" class="h3">Mutasi terbaru</h2>
            <a class="link mono" href="{{ route('movements.index') }}">RIWAYAT →</a>
        </div>
        @forelse ($recent as $m)
            <div class="row">
                <div class="row__main">
                    <strong>{{ $m->item->name ?? '—' }}</strong>
                    <span class="mono muted">{{ $m->created_at->format('d M, H:i') }} · {{ $m->user->name ?? 'Sistem' }}</span>
                </div>
                <span class="mono qty {{ $m->qty_class }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</span>
            </div>
        @empty
            <p class="empty-note muted">Belum ada mutasi.</p>
        @endforelse
    </section>
</div>
@endsection
