@extends('layouts.app')
@section('title', $item->name)

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header :title="$item->name" :subtitle="$item->sku.' · '.$item->category">
    @if ($owner)
        <a class="btn btn--ghost" href="{{ route('items.edit', $item) }}">Ubah</a>
        <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="Hapus {{ $item->name }} beserta seluruh riwayat mutasinya?">
            @csrf
            @method('DELETE')
            <button class="btn btn--danger" type="submit">Hapus</button>
        </form>
    @endif
</x-page-header>

@if ($item->photo_url)
    <img class="item-photo" src="{{ $item->photo_url }}" alt="Foto {{ $item->name }}">
@endif

<section class="stats" aria-label="Ringkasan barang">
    <div class="stat {{ $item->stock_status !== 'ok' ? 'stat--warn' : '' }}">
        <span class="stat__label mono">STOK SAAT INI</span>
        <span class="stat__value">{{ $item->stock_qty }} <small>{{ $item->unit }}</small></span>
        <span class="stat__hint"><x-stock-badge :status="$item->stock_status" /> <span class="muted">min {{ $item->min_stock }}</span></span>
    </div>
    @if ($owner)
        <div class="stat"><span class="stat__label mono">HARGA BELI</span><span class="stat__value stat__value--sm">{{ \App\Support\Access::rupiah($item->buy_price) }}</span></div>
    @endif
    <div class="stat"><span class="stat__label mono">HARGA JUAL</span><span class="stat__value stat__value--sm">{{ \App\Support\Access::rupiah($item->sell_price) }}</span></div>
    <div class="stat"><span class="stat__label mono">LOKASI RAK</span><span class="stat__value stat__value--sm">{{ $item->location ?: '—' }}</span><span class="stat__hint muted">{{ $item->supplier->name ?? 'Tanpa supplier' }}</span></div>
</section>

<div class="split split--wide-left">
    <section class="card card--flush" aria-labelledby="hist-title">
        <div class="card__head card__head--pad"><h2 id="hist-title" class="h3">Riwayat mutasi</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Waktu</th><th>Jenis</th><th class="num">Jumlah</th><th>Oleh</th><th>Catatan</th></tr></thead>
                <tbody>
                @forelse ($movements as $m)
                    <tr>
                        <td class="mono muted">{{ $m->created_at->format('d M Y, H:i') }}</td>
                        <td><span class="type type--{{ $m->type }}">{{ $m->type_label }}</span></td>
                        <td class="num mono {{ $m->qty_class }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td class="muted">{{ $m->user->name ?? '—' }}</td>
                        <td class="muted">{{ $m->note ?: ($m->supplier->name ?? '—') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty"><p class="muted">Belum ada mutasi untuk barang ini.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card__foot">{{ $movements->links('vendor.pagination.dark') }}</div>
    </section>

    <section class="card" aria-labelledby="quick-title">
        <h2 id="quick-title" class="h3">Catat mutasi</h2>
        @include('movements._form', ['items' => null, 'fixedItem' => $item, 'suppliers' => $suppliers, 'selected' => $item->id])
    </section>
</div>
@endsection
