@php $isNew = ! $item->exists; @endphp
<div class="form-grid">
    <div class="field">
        <label for="sku">Kode barang (SKU)</label>
        <input id="sku" name="sku" type="text" value="{{ old('sku', $item->sku) }}" maxlength="30" required placeholder="mis. OLI-001">
        @error('sku')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="name">Nama barang</label>
        <input id="name" name="name" type="text" value="{{ old('name', $item->name) }}" maxlength="120" required>
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="category">Kategori</label>
        <select id="category" name="category" required>
            @foreach ($categories as $c)<option value="{{ $c }}" @selected(old('category', $item->category) === $c)>{{ $c }}</option>@endforeach
        </select>
        @error('category')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="unit">Satuan</label>
        <select id="unit" name="unit" required>
            @foreach ($units as $u)<option value="{{ $u }}" @selected(old('unit', $item->unit) === $u)>{{ $u }}</option>@endforeach
        </select>
        @error('unit')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="buy_price">Harga beli (Rp)</label>
        <input id="buy_price" name="buy_price" type="number" min="0" step="1" inputmode="numeric" value="{{ old('buy_price', $item->buy_price ?? 0) }}" required>
        @error('buy_price')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="sell_price">Harga jual (Rp)</label>
        <input id="sell_price" name="sell_price" type="number" min="0" step="1" inputmode="numeric" value="{{ old('sell_price', $item->sell_price ?? 0) }}" required>
        @error('sell_price')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="min_stock">Batas stok minimum</label>
        <input id="min_stock" name="min_stock" type="number" min="0" step="1" inputmode="numeric" value="{{ old('min_stock', $item->min_stock ?? 5) }}" required>
        <p class="hint muted">Peringatan muncul saat stok sama dengan atau di bawah angka ini.</p>
        @error('min_stock')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="location">Lokasi rak</label>
        <input id="location" name="location" type="text" value="{{ old('location', $item->location) }}" maxlength="40" placeholder="mis. A1">
        @error('location')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="supplier_id">Supplier utama</label>
        <select id="supplier_id" name="supplier_id">
            <option value="">— Tidak ada —</option>
            @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((string) old('supplier_id', $item->supplier_id) === (string) $s->id)>{{ $s->name }}</option>@endforeach
        </select>
        @error('supplier_id')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field field--full">
        <label for="photo">Foto barang <span class="muted">(opsional, JPG/PNG/WebP, maks. 2 MB)</span></label>
        @if (! $isNew && $item->photo_url)
            <div class="photo-edit">
                <img class="thumb thumb--lg" src="{{ $item->photo_url }}" alt="Foto {{ $item->name }}">
                <label class="check"><input type="checkbox" name="remove_photo" value="1"> Hapus foto ini</label>
            </div>
        @endif
        <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        @error('photo')<p class="error">{{ $message }}</p>@enderror
    </div>
    @if ($isNew)
        <div class="field">
            <label for="initial_stock">Stok awal</label>
            <input id="initial_stock" name="initial_stock" type="number" min="0" step="1" inputmode="numeric" value="{{ old('initial_stock', 0) }}">
            <p class="hint muted">Dicatat sebagai mutasi masuk "Stok awal".</p>
            @error('initial_stock')<p class="error">{{ $message }}</p>@enderror
        </div>
    @endif
</div>
