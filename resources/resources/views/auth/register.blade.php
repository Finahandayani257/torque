@extends('layouts.guest')
@section('title', 'Daftar')

@section('content')
<div class="login card">
    <div class="login__brand">
        <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#8c1a2d" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <div><span class="brand__name">TORQUE</span><span class="brand__sub mono">STOK BENGKEL</span></div>
    </div>
    <h1 class="h2">Buat akun</h1>
    <p class="muted">Daftar untuk mulai mencatat stok bengkel.</p>

    <form method="post" action="{{ route('register') }}" class="form">
        @csrf
        <div class="field">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="100" autocomplete="name" required autofocus>
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <p class="hint muted">Minimal 8 karakter.</p>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="btn btn--primary btn--block" type="submit">Daftar</button>
    </form>

    <p class="login__switch muted">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection
