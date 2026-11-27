{{-- Dipakai di halaman Catat Mutasi (pilih barang) dan halaman barang (barang tetap). --}}
<form class="form" method="post" action="{{ route('movements.store') }}" data-movement-form>
    @csrf
    @if (isset($fixedItem))
        <input type="hidden" name="item_id" value="{{ $fixedItem->id }}">
        <input type="hidden" data-stock-fixed value="{{ $fixedItem->stock_qty }}">
    @else
        <div class="field">
            <label for="item_id">Barang</label>
            <select id="item_id" name="item_id" required data-item-select>
                <option value="" disabled @selected(! old('item_id', $selected))>Pilih barang…</option>
                @foreach ($items as $it)
                    <option value="{{ $it->id }}" data-sku="{{ $it->sku }}" data-stock="{{ $it->stock_qty }}" data-unit="{{ $it->unit }}" @selected((int) old('item_id', $selected) === $it->id)>{{ $it->name }} — {{ $it->sku }}</option>
                @endforeach
            </select>
            <button class="btn btn--ghost btn--small scan-btn" type="button" data-scan="#item_id" title="Pindai barcode dengan kamera">Pindai barcode barang</button>
            @error('item_id')<p class="error">{{ $message }}</p>@enderror
        </div>
    @endif

    <fieldset class="field seg" data-type-group>
        <legend>Jenis mutasi</legend>
        <label class="seg__opt"><input type="radio" name="type" value="in" @checked(old('type', 'in') === 'in')><span>Barang masuk</span></label>
        <label class="seg__opt"><input type="radio" name="type" value="out" @checked(old('type') === 'out')><span>Barang keluar</span></label>
        @error('type')<p class="error">{{ $message }}</p>@enderror
    </fieldset>

    <div class="field">
        <label for="quantity">Jumlah</label>
        <input id="quantity" name="quantity" type="number" min="1" step="1" inputmode="numeric" value="{{ old('quantity') }}" required data-qty>
        <p class="hint muted" data-stock-hint @if (! isset($fixedItem)) hidden @endif>
            @if (isset($fixedItem)) Stok tersedia: {{ $fixedItem->stock_qty }} {{ $fixedItem->unit }} @endif
        </p>
        @error('quantity')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div class="field" data-supplier-field>
        <label for="supplier_id">Supplier <span class="muted">(opsional, untuk barang masuk)</span></label>
        <select id="supplier_id" name="supplier_id">
            <option value="">— Tidak ada —</option>
            @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((string) old('supplier_id', isset($fixedItem) ? $fixedItem->supplier_id : '') === (string) $s->id)>{{ $s->name }}</option>@endforeach
        </select>
        @error('supplier_id')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="note">Catatan <span class="muted">(opsional)</span></label>
        <input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}" placeholder="mis. dipakai servis Beat B 1234 XYZ">
        @error('note')<p class="error">{{ $message }}</p>@enderror
    </div>

    <button class="btn btn--primary btn--block" type="submit">Simpan mutasi</button>
</form>
