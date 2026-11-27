@extends('layouts.app')
@section('title', 'Barang')

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header title="Barang" subtitle="Daftar suku cadang dan stok saat ini.">
    @if ($owner)<a class="btn btn--primary" href="{{ route('items.create') }}">+ Tambah barang</a>@endif
</x-page-header>

<form class="toolbar" method="get" action="{{ route('items.index') }}" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Cari</label>
        <div class="with-action">
            <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama atau kode barang…" autocomplete="off">
            <button class="btn btn--ghost btn--small" type="button" data-scan="#q" title="Pindai barcode dengan kamera">Pindai</button>
        </div>
    </div>
    <div class="field">
        <label for="category">Kategori</label>
        <select id="category" name="category">
            <option value="">Semua</option>
            @foreach ($categories as $c)<option value="{{ $c }}" @selected($filters['category'] === $c)>{{ $c }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="status">Stok</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <option value="ok" @selected($filters['status'] === 'ok')>Aman</option>
            <option value="low" @selected($filters['status'] === 'low')>Menipis</option>
            <option value="out" @selected($filters['status'] === 'out')>Habis</option>
        </select>
    </div>
    <div class="field">
        <label for="sort">Urutkan</label>
        <select id="sort" name="sort">
            @foreach ($sorts as $value => $label)<option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div class="toolbar__actions">
        <button class="btn btn--ghost" type="submit">Terapkan</button>
        <a class="btn btn--ghost" href="{{ route('items.index') }}">Reset</a>
    </div>
</form>

<p class="results mono muted">{{ $items->total() }} BARANG</p>

<div class="card card--flush">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Kategori</th>
                    <th class="num">Stok</th>
                    <th>Status</th>
                    @if ($owner)<th class="num">Harga beli</th>@endif
                    <th class="num">Harga jual</th>
                    <th>Rak</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>
                        <div class="cell-item">
                            @if ($item->photo_url)<img class="thumb" src="{{ $item->photo_url }}" alt="" loading="lazy">@else<span class="thumb thumb--empty" aria-hidden="true"></span>@endif
                            <div>
                                <a class="cell-link" href="{{ route('items.show', $item) }}"><strong>{{ $item->name }}</strong></a>
                                <span class="mono muted block">{{ $item->sku }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="muted">{{ $item->category }}</td>
                    <td class="num mono">{{ $item->stock_qty }} <small class="muted">{{ $item->unit }}</small></td>
                    <td><x-stock-badge :status="$item->stock_status" /></td>
                    @if ($owner)<td class="num mono">{{ \App\Support\Access::rupiah($item->buy_price) }}</td>@endif
                    <td class="num mono">{{ \App\Support\Access::rupiah($item->sell_price) }}</td>
                    <td class="mono muted">{{ $item->location ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $owner ? 7 : 6 }}">
                    <div class="empty">
                        <h2 class="h3">Tidak ada barang yang cocok</h2>
                        <p class="muted">Coba ubah kata kunci atau filter.</p>
                        <a class="btn btn--ghost" href="{{ route('items.index') }}">Reset filter</a>
                    </div>
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $items->links('vendor.pagination.dark') }}
@endsection
