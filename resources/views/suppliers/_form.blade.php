<div class="form-grid">
    <div class="field">
        <label for="name">Nama supplier</label>
        <input id="name" name="name" type="text" value="{{ old('name', $supplier->name) }}" maxlength="120" required>
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="phone">Telepon / WhatsApp</label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $supplier->phone) }}" maxlength="30">
        @error('phone')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field field--full">
        <label for="address">Alamat</label>
        <input id="address" name="address" type="text" value="{{ old('address', $supplier->address) }}" maxlength="255">
        @error('address')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>
