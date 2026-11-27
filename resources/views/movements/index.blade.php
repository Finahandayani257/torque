@extends('layouts.app')
@section('title', 'Mutasi stok')

@section('content')
<x-page-header title="Mutasi stok" subtitle="Seluruh riwayat barang masuk dan keluar. Riwayat tidak dapat diubah.">
    <a class="btn btn--primary" href="{{ route('movements.create') }}">+ Catat mutasi</a>
</x-page-header>

<form class="toolbar" method="get" action="{{ route('movements.index') }}" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Cari barang</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama atau kode barang…" autocomplete="off">
    </div>
    <div class="field">
        <label for="type">Jenis</label>
        <select id="type" name="type">
            <option value="">Semua</option>
            <option value="in" @selected($filters['type'] === 'in')>Masuk</option>
            <option value="out" @selected($filters['type'] === 'out')>Keluar</option>
            <option value="adj" @selected($filters['type'] === 'adj')>Opname</option>
        </select>
    </div>
    <div class="toolbar__actions">
        <button class="btn btn--ghost" type="submit">Terapkan</button>
        <a class="btn btn--ghost" href="{{ route('movements.index') }}">Reset</a>
    </div>
</form>

<p class="results mono muted">{{ $movements->total() }} MUTASI</p>

<div class="card card--flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th class="num">Jumlah</th><th>Oleh</th><th>Catatan</th></tr></thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="mono muted">{{ $m->created_at->format('d M Y, H:i') }}</td>
                    <td>
                        @if ($m->item)
                            <a class="cell-link" href="{{ route('items.show', $m->item) }}"><strong>{{ $m->item->name }}</strong></a>
                            <span class="mono muted block">{{ $m->item->sku }}</span>
                        @else — @endif
                    </td>
                    <td><span class="type type--{{ $m->type }}">{{ $m->type_label }}</span></td>
                    <td class="num mono {{ $m->qty_class }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                    <td class="muted">{{ $m->user->name ?? '—' }}</td>
                    <td class="muted">{{ $m->note ?: ($m->supplier->name ?? '—') }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><h2 class="h3">Tidak ada mutasi</h2><p class="muted">Belum ada riwayat yang cocok.</p><a class="btn btn--ghost" href="{{ route('movements.index') }}">Reset filter</a></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $movements->links('vendor.pagination.dark') }}
@endsection
