@extends('layouts.app')
@section('title', 'Daftar belanja')

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header title="Daftar belanja" subtitle="Barang yang stoknya menipis atau habis, dikelompokkan per supplier. Jumlah disarankan sampai dua kali batas minimum.">
    @if ($total)<button class="btn btn--ghost" type="button" onclick="window.print()">Cetak</button>@endif
</x-page-header>

@forelse ($groups as $g)
    <section class="card shop-group">
        <div class="card__head">
            <div>
                <h2 class="h3">{{ $g['supplier']->name ?? 'Tanpa supplier' }}</h2>
                @if ($g['supplier']?->phone)<span class="mono muted">{{ $g['supplier']->phone }}</span>@endif
            </div>
            <div class="shop-actions">
                <button class="btn btn--ghost btn--small" type="button" data-copy="{{ $g['message'] }}">Salin teks</button>
                @if ($g['whatsapp'])<a class="btn btn--primary btn--small" href="{{ $g['whatsapp'] }}" target="_blank" rel="noopener">Kirim WhatsApp</a>@endif
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th class="num">Stok</th><th class="num">Min.</th><th class="num">Beli</th>@if ($owner)<th class="num">Perkiraan</th>@endif</tr></thead>
                <tbody>
                @foreach ($g['items'] as $i)
                    <tr>
                        <td><a class="cell-link" href="{{ route('items.show', $i) }}"><strong>{{ $i->name }}</strong></a><span class="mono muted block">{{ $i->sku }}</span></td>
                        <td class="num mono">{{ $i->stock_qty }} <x-stock-badge :status="$i->stock_status" /></td>
                        <td class="num mono muted">{{ $i->min_stock }}</td>
                        <td class="num mono"><strong>{{ $i->suggested }}</strong> <small class="muted">{{ $i->unit }}</small></td>
                        @if ($owner)<td class="num mono">{{ \App\Support\Access::rupiah($i->suggested * $i->buy_price) }}</td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($owner)<p class="mono muted shop-total">PERKIRAAN TOTAL: {{ \App\Support\Access::rupiah($g['estimate']) }}</p>@endif
    </section>
@empty
    <div class="card empty">
        <h2 class="h3">Semua stok aman</h2>
        <p class="muted">Tidak ada barang yang menipis saat ini.</p>
    </div>
@endforelse
@endsection
