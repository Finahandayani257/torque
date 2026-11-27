<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    public const CATEGORIES = ['Oli & Pelumas', 'Rem', 'Mesin', 'Kelistrikan', 'Ban & Roda', 'Transmisi', 'Body & Aksesori', 'Lainnya'];

    public const UNITS = ['Pcs', 'Set', 'Liter', 'Botol', 'Meter'];

    /** Subquery stok: dihitung dari riwayat mutasi, bukan disimpan manual. */
    public const STOCK_SQL = '(SELECT COALESCE(SUM(stock_movements.quantity), 0) FROM stock_movements WHERE stock_movements.item_id = items.id)';

    protected $fillable = ['sku', 'name', 'category', 'unit', 'buy_price', 'sell_price', 'min_stock', 'location', 'photo', 'supplier_id'];

    protected function casts(): array
    {
        return ['buy_price' => 'integer', 'sell_price' => 'integer', 'min_stock' => 'integer'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Menambahkan kolom `stock_total` ke hasil query. */
    public function scopeWithStock(Builder $query): Builder
    {
        return $query->select('items.*')->selectRaw(self::STOCK_SQL.' as stock_total');
    }

    /** Stok habis atau di bawah/sama dengan batas minimum. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw(self::STOCK_SQL.' <= items.min_stock');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'out' => $query->whereRaw(self::STOCK_SQL.' <= 0'),
            'low' => $query->whereRaw(self::STOCK_SQL.' > 0 AND '.self::STOCK_SQL.' <= items.min_stock'),
            'ok' => $query->whereRaw(self::STOCK_SQL.' > items.min_stock'),
            default => $query,
        };
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }

    /** Stok saat ini (butuh withStock() atau loadStock()). */
    public function getStockQtyAttribute(): int
    {
        return (int) ($this->attributes['stock_total'] ?? $this->movements()->sum('quantity'));
    }

    /** out | low | ok */
    public function getStockStatusAttribute(): string
    {
        $qty = $this->stock_qty;

        return $qty <= 0 ? 'out' : ($qty <= $this->min_stock ? 'low' : 'ok');
    }
}
