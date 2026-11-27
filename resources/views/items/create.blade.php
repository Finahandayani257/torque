@extends('layouts.app')
@section('title', 'Tambah barang')

@section('content')
<x-page-header title="Tambah barang" subtitle="Isi data suku cadang baru." />
<form class="card form" method="post" enctype="multipart/form-data" action="{{ route('items.store') }}">
    @csrf
    @include('items._form')
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Simpan barang</button>
        <a class="btn btn--ghost" href="{{ route('items.index') }}">Batal</a>
    </div>
</form>
@endsection
