@extends('layouts.app')
@section('title', 'Profil')

@section('content')
<x-page-header title="Profil" subtitle="Ubah data akun dan kata sandi." />

<div class="split">
    <form class="card form" method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')
        <h2 class="h3">Data akun</h2>
        <div class="field">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="100" required>
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <p class="hint muted">Peran: <strong>{{ $user->role === 'owner' ? 'Pemilik' : 'Karyawan' }}</strong>. Hanya pemilik yang dapat mengubah peran dari menu Pengguna.</p>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Simpan</button></div>
    </form>

    <form class="card form" method="post" action="{{ route('profile.password') }}">
        @csrf
        @method('PUT')
        <h2 class="h3">Ganti kata sandi</h2>
        <div class="field">
            <label for="current_password">Kata sandi saat ini</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            @error('current_password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <p class="hint muted">Minimal 8 karakter.</p>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Ganti kata sandi</button></div>
    </form>
</div>
@endsection
