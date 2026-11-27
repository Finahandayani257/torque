@extends('layouts.guest')
@section('title', 'Lupa kata sandi')

@section('content')
<div class="login card">
    <div class="login__brand">
        <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><path d="M20.5 4.5a7 7 0 0 0-6.4 9.7L4.6 23.7a2.8 2.8 0 0 0 4 4l9.5-9.5a7 7 0 0 0 9.7-6.4l-4.3 4.3-3.5-.8-.8-3.5 4.3-4.3a7 7 0 0 0-3-.5Z" fill="none" stroke="#8e050a" stroke-width="1.8" stroke-linejoin="round"/></svg>
        <div><span class="brand__name">TORQUE</span><span class="brand__sub mono">STOK BENGKEL</span></div>
    </div>
    <h1 class="h2">Lupa kata sandi</h1>
    <p class="muted">Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.</p>

    @if (session('success'))<div class="flash flash--ok" role="status">{{ session('success') }}</div>@endif

    <form method="post" action="{{ route('password.email') }}" class="form">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn--primary btn--block" type="submit">Kirim tautan</button>
    </form>
    <p class="login__switch muted"><a href="{{ route('login') }}">← Kembali ke halaman masuk</a></p>
</div>
@endsection
