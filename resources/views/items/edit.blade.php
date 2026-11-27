@extends('layouts.app')
@section('title', 'Ubah barang')

@section('content')
<x-page-header title="Ubah barang" :subtitle="$item->sku" />
<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('items.update', $item) }}">
    @csrf
    @method('PUT')
    @include('items._form')
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Simpan perubahan</button>
        <a class="btn btn--ghost" href="{{ route('items.show', $item) }}">Batal</a>
    </div>
</form>
<p class="hint muted">Stok tidak diubah dari sini. Gunakan "Catat Mutasi" agar setiap perubahan stok tercatat.</p>
@endsection
