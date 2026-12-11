@extends('layouts.app')
@section('title', 'Servis baru')

@section('content')
<x-page-header title="Servis baru" subtitle="Isi data pelanggan dan barang yang dipakai. Stok berkurang otomatis setelah disimpan." />

<form class="form service-form" method="post" action="{{ route('services.store') }}" data-service-form>
    @csrf
    <div class="split split--wide-left">
        <div class="stack">
            <section class="card">
                <h2 class="h3">Pelanggan dan kendaraan</h2>
                <div class="form-grid">
                    <div class="field">
                        <label for="plate">Plat nomor</label>
                        <input id="plate" name="plate" type="text" list="plates" value="{{ old('plate') }}" maxlength="15" placeholder="mis. B 1234 XYZ" autocomplete="off" required data-plate>
                        <datalist id="plates">
                            @foreach ($plates as $p)<option value="{{ $p->plate }}" data-name="{{ $p->customer_name }}" data-phone="{{ $p->customer_phone }}" data-vehicle="{{ $p->vehicle }}">{{ $p->customer_name }}</option>@endforeach
                        </datalist>
                        <p class="hint muted">Plat yang pernah servis akan mengisi data otomatis.</p>
                        @error('plate')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="vehicle">Kendaraan</label>
                        <input id="vehicle" name="vehicle" type="text" value="{{ old('vehicle') }}" maxlength="80" placeholder="mis. Honda Beat 2020" data-fill="vehicle">
                        @error('vehicle')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="customer_name">Nama pelanggan</label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" maxlength="100" required data-fill="name">
                        @error('customer_name')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="customer_phone">Telepon / WhatsApp</label>
                        <input id="customer_phone" name="customer_phone" type="text" value="{{ old('customer_phone') }}" maxlength="30" data-fill="phone">
                        @error('customer_phone')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field field--full">
                        <label for="complaint">Keluhan / pekerjaan</label>
                        <input id="complaint" name="complaint" type="text" value="{{ old('complaint') }}" maxlength="255" placeholder="mis. ganti oli dan kampas rem depan">
                        @error('complaint')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card__head"><h2 class="h3">Barang yang dipakai</h2>
                    <button class="btn btn--ghost btn--small" type="button" data-add-line>+ Tambah barang</button>
                </div>
                @error('lines')<p class="error">{{ $message }}</p>@enderror
                @error('lines.*.item_id')<p class="error">{{ $message }}</p>@enderror
                @error('lines.*.quantity')<p class="error">{{ $message }}</p>@enderror

                <div class="lines" data-lines>
                    @php $oldLines = old('lines', []); @endphp
                    @foreach (array_values($oldLines) as $i => $line)
                        <div class="line" data-line>
                            <select name="lines[{{ $i }}][item_id]" aria-label="Barang" data-line-item required>
                                <option value="">Pilih barang…</option>
                                @foreach ($items as $it)
                                    <option value="{{ $it->id }}" data-price="{{ $it->sell_price }}" data-stock="{{ $it->stock_qty }}" data-unit="{{ $it->unit }}" @selected((string) ($line['item_id'] ?? '') === (string) $it->id)>{{ $it->name }} — stok {{ $it->stock_qty }}</option>
                                @endforeach
                            </select>
                            <input name="lines[{{ $i }}][quantity]" type="number" min="1" step="1" inputmode="numeric" value="{{ $line['quantity'] ?? 1 }}" aria-label="Jumlah" data-line-qty required>
                            <span class="line__sub mono" data-line-sub>Rp 0</span>
                            <button class="btn btn--ghost btn--small" type="button" data-remove-line aria-label="Hapus baris">✕</button>
                        </div>
                    @endforeach
                </div>
                <p class="empty-note muted" data-lines-empty @if (count($oldLines)) hidden @endif>Belum ada barang. Klik "+ Tambah barang", atau lewati jika hanya jasa.</p>

                <template data-line-template>
                    <div class="line" data-line>
                        <select name="lines[__i__][item_id]" aria-label="Barang" data-line-item required>
                            <option value="">Pilih barang…</option>
                            @foreach ($items as $it)
                                <option value="{{ $it->id }}" data-price="{{ $it->sell_price }}" data-stock="{{ $it->stock_qty }}" data-unit="{{ $it->unit }}" @disabled($it->stock_qty <= 0)>{{ $it->name }} — stok {{ $it->stock_qty }}</option>
                            @endforeach
                        </select>
                        <input name="lines[__i__][quantity]" type="number" min="1" step="1" inputmode="numeric" value="1" aria-label="Jumlah" data-line-qty required>
                        <span class="line__sub mono" data-line-sub>Rp 0</span>
                        <button class="btn btn--ghost btn--small" type="button" data-remove-line aria-label="Hapus baris">✕</button>
                    </div>
                </template>
            </section>
        </div>

        <aside class="card sticky" aria-label="Ringkasan biaya">
            <h2 class="h3">Ringkasan biaya</h2>
            <dl class="sum">
                <div><dt>Barang</dt><dd class="mono" data-sum-parts>Rp 0</dd></div>
                <div class="field sum__input">
                    <label for="labor_fee">Biaya jasa (Rp)</label>
                    <input id="labor_fee" name="labor_fee" type="number" min="0" step="1" inputmode="numeric" value="{{ old('labor_fee', 0) }}" data-labor>
                    @error('labor_fee')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="sum__total"><dt>Total</dt><dd class="mono" data-sum-total>Rp 0</dd></div>
            </dl>
            <div class="field">
                <label for="status">Status awal</label>
                <select id="status" name="status">
                    <option value="waiting" @selected(old('status', 'waiting') === 'waiting')>Menunggu</option>
                    <option value="working" @selected(old('status') === 'working')>Dikerjakan</option>
                    <option value="done" @selected(old('status') === 'done')>Selesai</option>
                </select>
                @error('status')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="paid">Bayar di muka (Rp, boleh kosong)</label>
                <input id="paid" name="paid" type="number" min="0" step="1" inputmode="numeric" value="{{ old('paid') }}" placeholder="0">
                @error('paid')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="method">Cara bayar</label>
                <select id="method" name="method">
                    @foreach (\App\Models\ServicePayment::METHODS as $k => $label)
                        <option value="{{ $k }}" @selected(old('method', 'cash') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn--primary btn--block" type="submit">Simpan servis</button>
            <p class="hint muted">Harga jual barang diambil dari data barang saat servis disimpan.</p>
        </aside>
    </div>
</form>
@endsection
