@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<x-page-header title="Pengguna" subtitle="Atur peran dan akses akun. Akun yang dinonaktifkan tidak bisa masuk, tetapi riwayat mutasinya tetap tersimpan." />

<div class="card card--flush">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Terdaftar</th><th class="num">Aksi</th></tr>
            </thead>
            <tbody>
            @foreach ($users as $u)
                @php $self = $u->id === auth()->id(); @endphp
                <tr @class(['row-off' => ! $u->is_active])>
                    <td>
                        <strong>{{ $u->name }}</strong>@if ($self)<span class="you mono">ANDA</span>@endif
                        <span class="mono muted block">{{ $u->email }}</span>
                    </td>
                    <td>
                        @if ($self)
                            <span class="badge badge--owner">PEMILIK</span>
                        @else
                            <form class="role-form" method="post" action="{{ route('users.role', $u) }}" data-confirm="Ubah peran {{ $u->name }}?">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="role-{{ $u->id }}">Peran {{ $u->name }}</label>
                                <select id="role-{{ $u->id }}" name="role" data-autosubmit-select>
                                    <option value="staff" @selected($u->role === 'staff')>Karyawan</option>
                                    <option value="owner" @selected($u->role === 'owner')>Pemilik</option>
                                </select>
                            </form>
                        @endif
                    </td>
                    <td>
                        @if ($u->is_active)
                            <span class="badge badge--ok"><span class="badge__dot" aria-hidden="true"></span>AKTIF</span>
                        @else
                            <span class="badge badge--off"><span class="badge__dot" aria-hidden="true"></span>NONAKTIF</span>
                        @endif
                    </td>
                    <td class="mono muted">{{ $u->created_at?->format('d M Y') }}</td>
                    <td class="actions">
                        @if ($self)
                            <span class="muted">—</span>
                        @else
                            <form method="post" action="{{ route('users.active', $u) }}" @if ($u->is_active) data-confirm="Nonaktifkan akun {{ $u->name }}? Ia tidak akan bisa masuk lagi." @endif>
                                @csrf
                                @method('PATCH')
                                <button class="btn btn--small {{ $u->is_active ? 'btn--danger' : 'btn--ghost' }}" type="submit">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<p class="hint muted">Harus selalu ada minimal satu pemilik aktif. Anda tidak dapat mengubah atau menonaktifkan akun Anda sendiri.</p>
@endsection
