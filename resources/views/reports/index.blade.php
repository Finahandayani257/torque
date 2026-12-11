@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
@php
    $max = max(1, $daily->max('total') ?? 1);
    $rp = fn ($n) => \App\Support\Access::rupiah($n);
    $delta = function (?int $d) {
        if ($d === null) return '';
        return '<span class="delta '.($d >= 0 ? 'delta--up' : 'delta--down').'">'.($d >= 0 ? '▲ ' : '▼ ').abs($d).'% vs periode sebelumnya</span>';
    };
@endphp
<x-page-header title="Laporan" subtitle="Pendapatan dihitung dari servis yang selesai. Uang diterima dan piutang dihitung dari catatan pembayaran. Servis dibatalkan tidak dihitung." />

<nav class="tabs presets" aria-label="Periode cepat">
    @foreach ($presets as $label => [$pf, $pt])
        <a class="tabs__item {{ $from->format('Y-m-d') === $pf && $to->format('Y-m-d') === $pt ? 'is-active' : '' }}" href="{{ route('reports.index', ['from' => $pf, 'to' => $pt]) }}">{{ $label }}</a>
    @endforeach
</nav>

<form class="toolbar" method="get" action="{{ route('reports.index') }}">
    <div class="field"><label for="from">Dari</label><input id="from" name="from" type="date" value="{{ $from->format('Y-m-d') }}"></div>
    <div class="field"><label for="to">Sampai</label><input id="to" name="to" type="date" value="{{ $to->format('Y-m-d') }}"></div>
    <div class="toolbar__actions">
        <button class="btn btn--primary" type="submit">Tampilkan</button>
        <a class="btn btn--ghost" href="{{ route('reports.index') }}">Bulan ini</a>
    </div>
    <div class="toolbar__actions toolbar__actions--end">
        <a class="btn btn--ghost" href="{{ route('reports.export.services', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}">Ekspor servis (CSV)</a>
        <a class="btn btn--ghost" href="{{ route('reports.export.stock') }}">Ekspor stok (CSV)</a>
    </div>
</form>

<section class="stats" aria-label="Ringkasan periode">
    <div class="stat"><span class="stat__label mono">JUMLAH SERVIS</span><span class="stat__value">{{ $summary['services'] }}</span><span class="stat__hint muted">{!! $delta($deltas['services']) !!}</span></div>
    <div class="stat"><span class="stat__label mono">PENDAPATAN</span><span class="stat__value stat__value--sm">{{ $rp($summary['revenue']) }}</span><span class="stat__hint muted">jasa {{ $rp($summary['labor']) }} · barang {{ $rp($summary['parts_revenue']) }}</span><span class="stat__hint muted">{!! $delta($deltas['revenue']) !!}</span></div>
    <div class="stat"><span class="stat__label mono">LABA KOTOR</span><span class="stat__value stat__value--sm qty--in">{{ $rp($summary['profit']) }}</span><span class="stat__hint muted">jasa + (jual − beli) barang</span><span class="stat__hint muted">{!! $delta($deltas['profit']) !!}</span></div>
    <div class="stat"><span class="stat__label mono">UANG DITERIMA</span><span class="stat__value stat__value--sm">{{ $rp($receivedTotal) }}</span><span class="stat__hint muted">menurut tanggal pembayaran</span></div>
    <div class="stat {{ $receivables->isNotEmpty() ? 'stat--warn' : '' }}"><span class="stat__label mono">PIUTANG</span><span class="stat__value stat__value--sm">{{ $rp($receivableTotal) }}</span><span class="stat__hint muted">{{ $receivables->count() }} servis selesai belum lunas</span></div>
</section>

<section class="card" aria-labelledby="daily-title">
    <h2 id="daily-title" class="h3">Pendapatan per hari</h2>
    @if ($daily->isEmpty())
        <p class="empty-note muted">Belum ada servis pada periode ini.</p>
    @else
        <ul class="bars" role="list">
            @foreach ($daily as $d)
                <li class="bars__row">
                    <span class="mono muted bars__day">{{ \Carbon\Carbon::parse($d['day'])->format('d M') }}</span>
                    <span class="bars__track"><span class="bars__fill" style="width: {{ max(2, round($d['total'] / $max * 100)) }}%"></span></span>
                    <span class="mono bars__val">{{ \App\Support\Access::rupiah($d['total']) }} <small class="muted">· {{ $d['n'] }} servis</small></span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<div class="split split--even">
    <section class="card" aria-labelledby="pay-title">
        <h2 id="pay-title" class="h3">Pembayaran diterima</h2>
        <p class="muted small-note">Per cara bayar pada periode ini.</p>
        @forelse (\App\Models\ServicePayment::METHODS as $key => $label)
            @php $r = $received->get($key); @endphp
            @if ($r)
                <div class="row">
                    <div class="row__main"><strong>{{ $label }}</strong><span class="mono muted">{{ $r->n }} pembayaran</span></div>
                    <span class="mono qty">{{ $rp((int) $r->total) }}</span>
                </div>
            @endif
        @empty
        @endforelse
        @if ($received->isEmpty())<p class="empty-note muted">Belum ada pembayaran pada periode ini.</p>@endif
    </section>

    <section class="card" aria-labelledby="ar-title">
        <h2 id="ar-title" class="h3">Piutang (belum lunas)</h2>
        <p class="muted small-note">Servis selesai pada periode ini, urut dari sisa terbesar.</p>
        @forelse ($receivables->take(6) as $s)
            <a class="row" href="{{ route('services.show', $s) }}">
                <div class="row__main"><strong>{{ $s->customer_name }}</strong><span class="mono muted">{{ $s->number }} · {{ $s->plate }}</span></div>
                <span class="mono qty">{{ $rp($s->balance) }}</span>
            </a>
        @empty
            <p class="empty-note muted">Tidak ada piutang. Semua servis selesai sudah lunas.</p>
        @endforelse
        @if ($receivables->count() > 6)<a class="link mono" href="{{ route('services.index', ['payment' => 'unpaid']) }}">LIHAT {{ $receivables->count() - 6 }} LAINNYA →</a>@endif
    </section>
</div>

<div class="split">
    <section class="card" aria-labelledby="top-title">
        <h2 id="top-title" class="h3">Barang paling banyak keluar</h2>
        @forelse ($top as $i => $t)
            <a class="row" href="{{ route('items.show', $t->id) }}">
                <div class="row__main"><strong>{{ $i + 1 }}. {{ $t->name }}</strong><span class="mono muted">{{ $t->sku }}</span></div>
                <span class="mono qty">{{ $t->qty }} <small>{{ $t->unit }}</small></span>
            </a>
        @empty
            <p class="empty-note muted">Belum ada barang keluar pada periode ini.</p>
        @endforelse
    </section>

    <section class="card" aria-labelledby="dormant-title">
        <h2 id="dormant-title" class="h3">Barang mengendap</h2>
        <p class="muted small-note">Masih ada stok tetapi tidak ada yang keluar dalam 30 hari terakhir.</p>
        @forelse ($dormant as $d)
            <a class="row" href="{{ route('items.show', $d) }}">
                <div class="row__main"><strong>{{ $d->name }}</strong><span class="mono muted">{{ $d->sku }} · modal {{ \App\Support\Access::rupiah($d->stock_qty * $d->buy_price) }}</span></div>
                <span class="mono qty">{{ $d->stock_qty }} <small>{{ $d->unit }}</small></span>
            </a>
        @empty
            <p class="empty-note muted">Tidak ada. Semua barang bergerak.</p>
        @endforelse
    </section>
</div>
@endsection
