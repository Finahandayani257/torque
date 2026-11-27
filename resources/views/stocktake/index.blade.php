@extends('layouts.app')
@section('title', 'Stok opname')

@section('content')
<x-page-header title="Stok opname" subtitle="Hitung barang di rak, isi jumlahnya, lalu simpan. Selisih tercatat otomatis sebagai penyesuaian." />

<form class="toolbar" method="get" action="{{ route('stocktake.index') }}" data-autosubmit>
    <div class="field">
        <label for="category">Kategori</label>
        <select id="category" name="category">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)<option value="{{ $c }}" @selected($category === $c)>{{ $c }}</option>@endforeach
        </select>
    </div>
    <div class="toolbar__actions"><button class="btn btn--ghost" type="submit">Terapkan</button></div>
</form>

<form class="form" method="post" action="{{ route('stocktake.store') }}" data-stocktake data-confirm="Simpan hasil stok opname? Selisih akan langsung mengubah stok.">
    @csrf
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th>Rak</th><th class="num">Stok sistem</th><th class="num">Hitungan fisik</th><th class="num">Selisih</th></tr></thead>
                <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td><strong>{{ $item->name }}</strong><span class="mono muted block">{{ $item->sku }}</span></td>
                        <td class="mono muted">{{ $item->location ?: '—' }}</td>
                        <td class="num mono" data-system="{{ $item->stock_qty }}">{{ $item->stock_qty }} <small class="muted">{{ $item->unit }}</small></td>
                        <td class="num"><input class="count-input" type="number" min="0" step="1" inputmode="numeric" name="counts[{{ $item->id }}]" value="{{ old('counts.'.$item->id) }}" aria-label="Hitungan fisik {{ $item->name }}" data-count></td>
                        <td class="num mono" data-diff>—</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty"><p class="muted">Tidak ada barang.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="stocktake-bar">
        <div class="field field--grow">
            <label for="note">Catatan <span class="muted">(opsional)</span></label>
            <input id="note" name="note" type="text" maxlength="150" value="{{ old('note') }}" placeholder="mis. opname akhir bulan">
        </div>
        <p class="mono muted" data-summary>Kosongkan kolom jika barang tidak dihitung.</p>
        <button class="btn btn--primary" type="submit">Simpan hasil opname</button>
    </div>
</form>
@endsection
