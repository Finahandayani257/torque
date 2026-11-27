<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = ['item_id', 'user_id', 'supplier_id', 'service_id', 'type', 'quantity', 'note'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** MASUK | KELUAR | OPNAME */
    public function getTypeLabelAttribute(): string
    {
        return ['in' => 'MASUK', 'out' => 'KELUAR', 'adj' => 'OPNAME'][$this->type] ?? strtoupper($this->type);
    }

    public function getQtyClassAttribute(): string
    {
        return $this->quantity > 0 ? 'qty--in' : 'qty--out';
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
