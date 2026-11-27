@extends('layouts.app')
@section('title', 'Servis')

@section('content')
<x-page-header title="Servis" subtitle="Setiap servis otomatis mengurangi stok barang yang dipakai.">
    <a class="btn btn--primary" href="{{ route('services.create') }}">+ Servis baru</a>
</x-page-header>

<form class="toolbar" method="get" action="{{ route('services.index') }}" role="search" data-autosubmit>
    <div class="field field--grow">
        <label for="q">Cari</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="No. servis, plat, atau nama pelanggan…" autocomplete="off">
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <option value="done" @selected($filters['status'] === 'done')>Selesai</option>
            <option value="canceled" @selected($filters['status'] === 'canceled')>Dibatalkan</option>
        </select>
    </div>
    <div class="toolbar__actions">
        <button class="btn btn--ghost" type="submit">Terapkan</button>
        <a class="btn btn--ghost" href="{{ route('services.index') }}">Reset</a>
    </div>
</form>

<p class="results mono muted">{{ $services->total() }} SERVIS</p>

<div class="card card--flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>No. servis</th><th>Pelanggan</th><th>Kendaraan</th><th class="num">Total</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($services as $s)
                <tr @class(['row-off' => $s->is_canceled])>
                    <td>
                        <a class="cell-link" href="{{ route('services.show', $s) }}"><strong class="mono">{{ $s->number }}</strong></a>
                        <span class="mono muted block">{{ $s->created_at->format('d M Y, H:i') }}</span>
                    </td>
                    <td>{{ $s->customer_name }}<span class="mono muted block">{{ $s->customer_phone ?: '—' }}</span></td>
                    <td><span class="plate mono">{{ $s->plate }}</span><span class="muted block">{{ $s->vehicle ?: '—' }}</span></td>
                    <td class="num mono">{{ \App\Support\Access::rupiah($s->total) }}</td>
                    <td>
                        @if ($s->is_canceled)<span class="badge badge--off">DIBATALKAN</span>@else<span class="badge badge--ok"><span class="badge__dot" aria-hidden="true"></span>SELESAI</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><h2 class="h3">Belum ada servis</h2><p class="muted">Catat servis pertama untuk mulai.</p><a class="btn btn--primary" href="{{ route('services.create') }}">+ Servis baru</a></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{ $services->links('vendor.pagination.dark') }}
@endsection
