@extends('layouts.app')
@section('title', 'Supplier')

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header title="Supplier" subtitle="Pemasok suku cadang bengkel.">
    @if ($owner)<a class="btn btn--primary" href="{{ route('suppliers.create') }}">+ Tambah supplier</a>@endif
</x-page-header>

<div class="card card--flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Supplier</th><th>Telepon</th><th>Alamat</th><th class="num">Barang</th>@if ($owner)<th class="col-actions"><span class="sr-only">Aksi</span></th>@endif</tr></thead>
            <tbody>
            @forelse ($suppliers as $s)
                <tr>
                    <td><strong>{{ $s->name }}</strong></td>
                    <td class="mono muted">{{ $s->phone ?: '—' }}</td>
                    <td class="muted">{{ $s->address ?: '—' }}</td>
                    <td class="num mono">{{ $s->items_count }}</td>
                    @if ($owner)
                        <td class="col-actions">
                            <div class="actions__box">
                                <a class="btn btn--ghost btn--small" href="{{ route('suppliers.edit', $s) }}">Ubah</a>
                                <form method="post" action="{{ route('suppliers.destroy', $s) }}" data-confirm="Hapus supplier {{ $s->name }}? Barang terkait tidak ikut terhapus.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn--danger btn--small" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $owner ? 5 : 4 }}"><div class="empty"><p class="muted">Belum ada supplier.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
