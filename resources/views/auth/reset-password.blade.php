@extends('layouts.guest')
@section('title', 'Atur ulang kata sandi')

@section('content')
<div class="login card">
    <div class="login__brand">
        <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#8e050a" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <div><span class="brand__name">TORQUE</span><span class="brand__sub mono">STOK BENGKEL</span></div>
    </div>
    <h1 class="h2">Kata sandi baru</h1>

    <form method="post" action="{{ route('password.update') }}" class="form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required autofocus>
            <p class="hint muted">Minimal 8 karakter.</p>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>
        <button class="btn btn--primary btn--block" type="submit">Simpan kata sandi</button>
    </form>
</div>
@endsection
