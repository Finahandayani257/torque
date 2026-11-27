@extends('layouts.app')
@section('title', 'Tambah supplier')

@section('content')
<x-page-header title="Tambah supplier" />
<form class="card form" method="post" action="{{ route('suppliers.store') }}">
    @csrf
    @include('suppliers._form')
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Simpan</button>
        <a class="btn btn--ghost" href="{{ route('suppliers.index') }}">Batal</a>
    </div>
</form>
@endsection
