@extends('layouts.app')
@section('title', 'Ubah supplier')

@section('content')
<x-page-header title="Ubah supplier" :subtitle="$supplier->name" />
<form class="card form" method="post" action="{{ route('suppliers.update', $supplier) }}">
    @csrf
    @method('PUT')
    @include('suppliers._form')
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Simpan perubahan</button>
        <a class="btn btn--ghost" href="{{ route('suppliers.index') }}">Batal</a>
    </div>
</form>
@endsection
