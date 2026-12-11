@extends('layouts.app')
@section('title', 'Servis '.$service->number)

@section('content')
@php $owner = \App\Support\Access::owner(); @endphp
<x-page-header :title="'Servis '.$service->number" :subtitle="$service->created_at->format('d M Y, H:i').' · dicatat oleh '.($service->user->name ?? '—')">
    <a class="btn btn--ghost" href="{{ route('services.print', $service) }}" target="_blank" rel="noopener">Cetak nota</a>
    @if ($owner && ! $service->is_canceled && $service->paid_total === 0)
        <form method="post" action="{{ route('services.cancel', $service) }}" data-confirm="Batalkan servis {{ $service->number }}? Stok barang akan dikembalikan.">
            @csrf
            <button class="btn btn--danger" type="submit">Batalkan servis</button>
        </form>
    @endif
</x-page-header>

@error('status')<div class="flash flash--err" role="alert">{{ $message }}</div>@enderror
@if ($service->is_canceled)
    <div class="flash flash--err" role="status">Servis ini sudah dibatalkan. Stok barang telah dikembalikan lewat mutasi masuk.</div>
@endif

<div class="split split--wide-left">
    <section class="card card--flush">
        <div class="card__head card__head--pad"><h2 class="h3">Rincian</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                @forelse ($service->lines as $l)
                    <tr>
                        <td>{{ $l->item_name }}</td>
                        <td class="num mono">{{ $l->quantity }}</td>
                        <td class="num mono">{{ \App\Support\Access::rupiah($l->unit_price) }}</td>
                        <td class="num mono">{{ \App\Support\Access::rupiah($l->subtotal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">Tanpa barang (hanya jasa).</td></tr>
                @endforelse
                <tr><td colspan="3" class="num muted">Biaya jasa</td><td class="num mono">{{ \App\Support\Access::rupiah($service->labor_fee) }}</td></tr>
                <tr class="total-row"><td colspan="3" class="num"><strong>Total</strong></td><td class="num mono"><strong>{{ \App\Support\Access::rupiah($service->total) }}</strong></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="stack">
        <section class="card">
            <div class="card__head"><h2 class="h3">Status</h2><x-service-status :service="$service" /></div>
            @unless ($service->is_canceled)
                <ol class="steps" aria-label="Alur servis">
                    @php $order = ['waiting', 'working', 'done']; $at = array_search($service->status, $order, true); @endphp
                    @foreach ($order as $i => $st)
                        <li @class(['steps__item', 'is-done' => $i < $at, 'is-now' => $i === $at])>{{ \App\Models\Service::STATUSES[$st] }}</li>
                    @endforeach
                </ol>
                @if ($service->next_statuses)
                    <div class="form-actions">
                        @foreach ($service->next_statuses as $next)
                            <form method="post" action="{{ route('services.status', $service) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="btn {{ $loop->last ? 'btn--primary' : 'btn--ghost' }} btn--small" type="submit">{{ $next === 'working' ? 'Mulai dikerjakan' : 'Tandai selesai' }}</button>
                            </form>
                        @endforeach
                    </div>
                @endif
            @endunless
        </section>

        @unless ($service->is_canceled)
        <section class="card">
            <div class="card__head"><h2 class="h3">Pembayaran</h2><x-payment-badge :service="$service" /></div>
            <dl class="sum">
                <div><dt>Total</dt><dd class="mono">{{ \App\Support\Access::rupiah($service->total) }}</dd></div>
                <div><dt>Sudah dibayar</dt><dd class="mono">{{ \App\Support\Access::rupiah($service->paid_total) }}</dd></div>
                <div class="sum__total"><dt>Sisa</dt><dd class="mono">{{ \App\Support\Access::rupiah($service->balance) }}</dd></div>
            </dl>
            @foreach ($service->payments as $pay)
                <div class="row">
                    <div class="row__main"><strong class="mono">{{ \App\Support\Access::rupiah($pay->amount) }}</strong><span class="mono muted">{{ $pay->paid_at->format('d M Y, H:i') }} · {{ $pay->method_label }}{{ $pay->user ? ' · '.$pay->user->name : '' }}</span></div>
                    @if ($owner)
                        <form method="post" action="{{ route('services.payments.destroy', [$service, $pay]) }}" data-confirm="Hapus pembayaran {{ \App\Support\Access::rupiah($pay->amount) }}?">
                            @csrf @method('delete')
                            <button class="btn btn--ghost btn--small" type="submit">Hapus</button>
                        </form>
                    @endif
                </div>
            @endforeach
            @if ($service->balance > 0)
                <form class="form" method="post" action="{{ route('services.pay', $service) }}">
                    @csrf
                    <div class="field">
                        <label for="amount">Jumlah bayar (Rp)</label>
                        <input id="amount" name="amount" type="number" min="1" max="{{ $service->balance }}" step="1" inputmode="numeric" value="{{ old('amount', $service->balance) }}" required>
                        @error('amount')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="method">Cara bayar</label>
                        <select id="method" name="method">
                            @foreach (\App\Models\ServicePayment::METHODS as $k => $label)
                                <option value="{{ $k }}" @selected(old('method', 'cash') === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn--primary btn--block" type="submit">Catat pembayaran</button>
                </form>
            @endif
        </section>
        @endunless

        <section class="card">
            <h2 class="h3">Pelanggan</h2>
            <dl class="kv">
                <div><dt class="mono">NAMA</dt><dd>{{ $service->customer_name }}</dd></div>
                <div><dt class="mono">TELEPON</dt><dd class="mono">{{ $service->customer_phone ?: '—' }}</dd></div>
                <div><dt class="mono">PLAT</dt><dd><span class="plate mono">{{ $service->plate }}</span></dd></div>
                <div><dt class="mono">KENDARAAN</dt><dd>{{ $service->vehicle ?: '—' }}</dd></div>
                <div><dt class="mono">KELUHAN</dt><dd>{{ $service->complaint ?: '—' }}</dd></div>
            </dl>
        </section>

        <section class="card">
            <h2 class="h3">Riwayat plat {{ $service->plate }}</h2>
            @forelse ($history as $h)
                <a class="row" href="{{ route('services.show', $h) }}">
                    <div class="row__main"><strong class="mono">{{ $h->number }}</strong><span class="mono muted">{{ $h->created_at->format('d M Y') }} · {{ $h->complaint ?: 'tanpa keterangan' }}</span></div>
                    <span class="mono qty">{{ \App\Support\Access::rupiah($h->total) }}</span>
                </a>
            @empty
                <p class="empty-note muted">Belum ada servis lain untuk plat ini.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
