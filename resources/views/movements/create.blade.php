@extends('layouts.app')
@section('title', 'Catat mutasi')

@section('content')
<x-page-header title="Catat mutasi" subtitle="Barang masuk dari supplier atau keluar untuk servis." />
<div class="narrow card">
    @include('movements._form', ['fixedItem' => null])
</div>
@endsection
