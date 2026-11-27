@extends('layouts.app')
@section('title', 'Servis '.$service->number)

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header :title="'Servis '.$service->number" :subtitle="$service->created_at->format('d M Y, H:i').' · dicatat oleh '.($service->user->name ?? '—')">
    <a class="btn btn--ghost" href="{{ route('services.print', $service) }}" target="_blank" rel="noopener">Cetak nota</a>
    @if ($owner && ! $service->is_canceled)
        <form method="post" action="{{ route('services.cancel', $service) }}" data-confirm="Batalkan servis {{ $service->number }}? Stok barang akan dikembalikan.">
            @csrf
            <button class="btn btn--danger" type="submit">Batalkan servis</button>
        </form>
    @endif
</x-page-header>

@if ($service->is_canceled)
    <div class="flash flash--err" role="status">Servis ini sudah dibatalkan. Stok barang telah dikembalikan lewat mutasi masuk.</div>
@endif

<div class="split split--wide-left">
    <section class="card card--flush">
        <div class="card__head card__head--pad"><h2 class="h3">Rincian</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                @forelse ($service->lines as $l)
                    <tr>
                        <td>{{ $l->item_name }}</td>
                        <td class="num mono">{{ $l->quantity }}</td>
                        <td class="num mono">{{ \App\Support\Access::rupiah($l->unit_price) }}</td>
                        <td class="num mono">{{ \App\Support\Access::rupiah($l->subtotal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">Tanpa barang (hanya jasa).</td></tr>
                @endforelse
                <tr><td colspan="3" class="num muted">Biaya jasa</td><td class="num mono">{{ \App\Support\Access::rupiah($service->labor_fee) }}</td></tr>
                <tr class="total-row"><td colspan="3" class="num"><strong>Total</strong></td><td class="num mono"><strong>{{ \App\Support\Access::rupiah($service->total) }}</strong></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="stack">
        <section class="card">
            <h2 class="h3">Pelanggan</h2>
            <dl class="kv">
                <div><dt class="mono">NAMA</dt><dd>{{ $service->customer_name }}</dd></div>
                <div><dt class="mono">TELEPON</dt><dd class="mono">{{ $service->customer_phone ?: '—' }}</dd></div>
                <div><dt class="mono">PLAT</dt><dd><span class="plate mono">{{ $service->plate }}</span></dd></div>
                <div><dt class="mono">KENDARAAN</dt><dd>{{ $service->vehicle ?: '—' }}</dd></div>
                <div><dt class="mono">KELUHAN</dt><dd>{{ $service->complaint ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="card">
            <h2 class="h3">Riwayat plat {{ $service->plate }}</h2>
            @forelse ($history as $h)
                <a class="row" href="{{ route('services.show', $h) }}">
                    <div class="row__main"><strong class="mono">{{ $h->number }}</strong><span class="mono muted">{{ $h->created_at->format('d M Y') }} · {{ $h->complaint ?: 'tanpa keterangan' }}</span></div>
                    <span class="mono qty">{{ \App\Support\Access::rupiah($h->total) }}</span>
                </a>
            @empty
                <p class="empty-note muted">Belum ada servis lain untuk plat ini.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
